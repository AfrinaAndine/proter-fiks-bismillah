<?php

namespace App\Services;

use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\ReceivablePayment;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function __construct(private readonly PurchaseReturnService $purchaseReturns, private readonly SaleReturnService $saleReturns, private readonly FifoInventoryService $fifo) {}

    /** Tambahan service: menjalankan aturan verifikasi dari Use Case Diagram. */
    public function verifikasiPembelian(Purchase $purchase, User $reviewer): Purchase
    {
        return DB::transaction(function () use ($purchase, $reviewer) {
            $purchase = Purchase::query()->with('details')->lockForUpdate()->findOrFail($purchase->getKey());
            $this->ensureReviewable($purchase, $reviewer);
            $this->fifo->receivePurchase($purchase);
            $purchase->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);

            return $purchase;
        });
    }

    public function verifikasiPenjualan(Sale $sale, User $reviewer): Sale
    {
        return DB::transaction(function () use ($sale, $reviewer) {
            $sale = Sale::query()->with('details')->lockForUpdate()->findOrFail($sale->getKey());
            $this->ensureReviewable($sale, $reviewer);
            $this->fifo->issueSale($sale);
            $sale->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            return $sale;
        });
    }

    public function verifikasiReturPembelian(PurchaseReturn $return, User $reviewer): PurchaseReturn
    {
        return DB::transaction(function () use ($return, $reviewer) { $return = PurchaseReturn::with('details')->lockForUpdate()->findOrFail($return->getKey()); $this->ensureReviewable($return, $reviewer); $this->purchaseReturns->mengurangiStok($return); $return->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]); return $return; });
    }

    public function verifikasiReturPenjualan(SaleReturn $return, User $reviewer): SaleReturn
    {
        return DB::transaction(function () use ($return, $reviewer) { $return = SaleReturn::with('details.product')->lockForUpdate()->findOrFail($return->getKey()); $this->ensureReviewable($return, $reviewer); $this->saleReturns->penambahanStok($return); $return->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]); return $return; });
    }

    public function verifikasiPembayaranHutang(PayablePayment $payment, User $reviewer): PayablePayment
    {
        return DB::transaction(function () use ($payment, $reviewer) {
            $payment = PayablePayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $this->ensureReviewable($payment, $reviewer);
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($payment->purchase_invoice_number);
            $alreadyVerified = (float) $purchase->payments()
                ->where('status', 'verified')
                ->where('payment_number', '!=', $payment->getKey())
                ->sum('total');
            $reservedReturns = (float) $purchase->returns()
                ->whereIn('status', ['pending', 'verified'])
                ->sum('total');
            if ($alreadyVerified + (float) $payment->total + $reservedReturns > (float) $purchase->total) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini melebihi sisa utang yang masih harus dibayar.']);
            }
            $payment->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            return $payment;
        });
    }


    public function verifikasiPembayaranPiutang(ReceivablePayment $payment, User $reviewer): ReceivablePayment
    {
        return DB::transaction(function () use ($payment, $reviewer) {
            $payment = ReceivablePayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $this->ensureReviewable($payment, $reviewer);
            $sale = Sale::query()->lockForUpdate()->findOrFail($payment->sale_id);
            $alreadyVerified = (float) $sale->payments()
                ->where('status', 'verified')
                ->where('payment_number', '!=', $payment->getKey())
                ->sum('total');
            $reservedReturns = (float) $sale->returns()
                ->whereIn('status', ['pending', 'verified'])
                ->sum('total');
            if ($alreadyVerified + (float) $payment->total + $reservedReturns > (float) $sale->total) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini melebihi sisa piutang yang masih dapat diterima.']);
            }
            $payment->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            return $payment;
        });
    }

    /** Menolak transaksi tanpa menghasilkan dampak persediaan atau jurnal. */
    public function reject(Model $transaction, User $reviewer, string $reason): Model
    {
        return DB::transaction(function () use ($transaction, $reviewer, $reason) {
            $transaction = $transaction->newQuery()->lockForUpdate()->findOrFail($transaction->getKey());
            $this->ensureReviewable($transaction, $reviewer);
            $transaction->update(['status' => 'rejected', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => $reason]);
            return $transaction;
        });
    }

    private function ensureReviewable(Model $transaction, User $reviewer): void
    {
        if ($transaction->status !== 'pending') throw ValidationException::withMessages(['status' => 'Transaksi ini sudah diproses dan tidak dapat diperiksa kembali.']);
        if ((int) $transaction->created_by === (int) $reviewer->getKey()) throw ValidationException::withMessages(['status' => 'Pembuat transaksi tidak dapat memverifikasi transaksinya sendiri.']);
    }
}
