<?php

namespace App\Services;

use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\OperationalExpense;
use App\Models\TaxTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function __construct(
        private readonly PurchaseReturnService $purchaseReturns,
        private readonly FifoInventoryService $fifo,
        private readonly JournalPostingService $journals,
    ) {}

    public function verifikasiPembelian(Purchase $purchase, User $reviewer): Purchase
    {
        return DB::transaction(function () use ($purchase, $reviewer) {
            $purchase = Purchase::query()->with('details')->lockForUpdate()->findOrFail($purchase->getKey());
            $this->ensureReviewable($purchase, $reviewer);
            $this->fifo->receivePurchase($purchase);
            $purchase->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);

            $taxAmount = (float) ($purchase->tax_amount ?? 0);
            $baseAmount = max(0, round((float) $purchase->total - $taxAmount, 2));
            $this->journals->postTaxedPair(
                'purchase', $purchase->payment_type, 'purchase', $purchase->getKey(),
                $purchase->transaction_date->toDateString(), 'Pembelian '.$purchase->getKey(), $baseAmount, $taxAmount,
            );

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
            $sale->load('details');

            $taxAmount = (float) ($sale->tax_amount ?? 0);
            $baseAmount = max(0, round((float) $sale->total - $taxAmount, 2));
            $this->journals->postTaxedPair(
                'sale', $sale->payment_type, 'sale_revenue', $sale->getKey(),
                $sale->transaction_date->toDateString(), 'Penjualan '.$sale->getKey(), $baseAmount, $taxAmount,
            );

            if ($sale->details->contains(fn ($detail) => $detail->cost_subtotal === null)) {
                throw ValidationException::withMessages(['journal' => 'Biaya FIFO belum lengkap sehingga jurnal HPP tidak dapat dibuat.']);
            }
            $hpp = (float) $sale->details->sum('cost_subtotal');
            if ($hpp > 0) {
                $this->journals->postPair(
                    'sale_hpp', 'fifo', 'sale_hpp', $sale->getKey(),
                    $sale->transaction_date->toDateString(), 'HPP Penjualan '.$sale->getKey(), $hpp,
                );
            }

            return $sale;
        });
    }

    public function verifikasiReturPembelian(PurchaseReturn $return, User $reviewer): PurchaseReturn
    {
        return DB::transaction(function () use ($return, $reviewer) {
            $return = PurchaseReturn::query()->with(['details', 'purchase'])->lockForUpdate()->findOrFail($return->getKey());
            $this->ensureReviewable($return, $reviewer);
            $this->purchaseReturns->mengurangiStok($return);
            $return->load('details');

            $fifoValue = (float) $return->details->sum('cost_subtotal');
            // Nilai bersih retur = DPP Kena PPN + DPP Non-PPN; harus sama dengan nilai layer FIFO
            // yang dikembalikan agar kredit persediaan seimbang dengan debit kas/utang + PPN.
            $netBase = max(0, round((float) $return->total - (float) $return->tax_amount, 2));
            if (abs($fifoValue - $netBase) > 0.01) {
                throw ValidationException::withMessages([
                    'journal' => 'Nilai bersih retur pemasok berbeda dari biaya layer FIFO. Jurnal otomatis dihentikan agar nilai persediaan tidak salah; periksa alokasi biaya angkut/diskon pada faktur asal.',
                ]);
            }

            $return->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            $this->journals->postTaxedPair(
                'purchase_return', $return->purchase->payment_type, 'purchase_return', $return->getKey(),
                $return->transaction_date->toDateString(), 'Retur Pembelian '.$return->getKey(),
                $netBase, (float) $return->tax_amount,
            );

            return $return;
        });
    }

    public function verifikasiPembayaranHutang(PayablePayment $payment, User $reviewer): PayablePayment
    {
        return DB::transaction(function () use ($payment, $reviewer) {
            $payment = PayablePayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $this->ensureReviewable($payment, $reviewer);
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($payment->purchase_invoice_number);
            $alreadyVerified = (float) $purchase->payments()
                ->where('status', 'verified')->where('payment_number', '!=', $payment->getKey())->sum('total');
            $reservedReturns = (float) $purchase->returns()->whereIn('status', ['pending', 'verified'])->sum('total');
            $outstanding = max(0, (float) $purchase->total - $alreadyVerified - $reservedReturns);
            if ((float) $payment->total > $outstanding) {
                $message = $outstanding <= 0
                    ? 'Tagihan sudah lunas dan tidak dapat menerima pembayaran tambahan.'
                    : 'Nominal pembayaran melebihi sisa hutang. Sisa hutang saat ini Rp'
                        .number_format($outstanding, 2, ',', '.').'.';
                throw ValidationException::withMessages(['payment' => $message]);
            }
            $payment->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            $this->journals->postPair(
                'payable_payment', $payment->payment_method ?: 'cash', 'payable_payment', $payment->getKey(),
                $payment->transaction_date->toDateString(), 'Pembayaran Utang '.$payment->getKey(), (float) $payment->total,
            );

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
                ->where('status', 'verified')->where('payment_number', '!=', $payment->getKey())->sum('total');
            $reservedReturns = (float) $sale->returns()->whereIn('status', ['pending', 'verified'])->sum('total');
            $outstanding = max(0, (float) $sale->total - $alreadyVerified - $reservedReturns);
            if ((float) $payment->total > $outstanding) {
                $message = $outstanding <= 0
                    ? 'Tagihan sudah lunas dan tidak dapat menerima pembayaran tambahan.'
                    : 'Nominal pembayaran melebihi sisa piutang. Sisa piutang saat ini Rp'
                        .number_format($outstanding, 2, ',', '.').'.';
                throw ValidationException::withMessages(['payment' => $message]);
            }
            $payment->update(['status' => 'verified', 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'rejection_reason' => null]);
            $this->journals->postPair(
                'receivable_payment', 'default', 'receivable_payment', $payment->getKey(),
                $payment->transaction_date->toDateString(), 'Pembayaran Piutang '.$payment->getKey(), (float) $payment->total,
            );

            return $payment;
        });
    }

    public function verifikasiBeban(OperationalExpense $expense, User $reviewer): OperationalExpense
    {
        return DB::transaction(function () use ($expense, $reviewer) {
            $expense = OperationalExpense::query()->lockForUpdate()->findOrFail($expense->getKey());
            $this->ensureReviewable($expense, $reviewer);
            $expense->update([
                'status' => 'verified',
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->journals->postPairWithSelectedDebit(
                (string) $expense->account_code, 'cash', 'operational_expense', $expense->getKey(),
                $expense->transaction_date->toDateString(),
                'Beban Operasional '.$expense->getKey().' - '.$expense->name,
                (float) $expense->total,
            );

            return $expense;
        });
    }

    /** Owner memverifikasi transaksi pajak yang diinput Kepala Admin, lalu jurnal dibentuk. */
    public function verifikasiPajak(TaxTransaction $tax, User $reviewer): TaxTransaction
    {
        return DB::transaction(function () use ($tax, $reviewer) {
            $tax = TaxTransaction::query()->lockForUpdate()->findOrFail($tax->getKey());
            $this->ensureReviewable($tax, $reviewer);
            $tax->update([
                'status' => 'verified',
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
            app(TaxTransactionService::class)->post($tax);

            return $tax;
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
        if ($transaction->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Transaksi ini sudah diproses dan tidak dapat diperiksa kembali.',
            ]);
        }

        // Pembayaran utang (Kepala Admin) dan pembayaran piutang (Admin Piutang)
        // memang diinput sekaligus diverifikasi oleh role yang sama sesuai alur VOGILE.
        // Transaksi lain tetap menerapkan maker-checker.
        $selfVerificationAllowed = $transaction instanceof PayablePayment
            || $transaction instanceof ReceivablePayment;

        if (! $selfVerificationAllowed
            && (int) $transaction->created_by === (int) $reviewer->getKey()) {
            throw ValidationException::withMessages([
                'status' => 'Pembuat transaksi tidak dapat memverifikasi transaksinya sendiri.',
            ]);
        }
    }
}
