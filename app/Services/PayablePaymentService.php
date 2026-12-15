<?php

namespace App\Services;

use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\User;
use App\Repositories\PayablePaymentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayablePaymentService
{
    public function __construct(private readonly PayablePaymentRepository $repository, private readonly CodeGeneratorService $codes) {}

    /** Fungsi cekSaldoHutang() dari class diagram. */
    public function cekSaldoHutang(Purchase $purchase): float
    {
        $reservedPayments = (float) $purchase->payments()
            ->whereIn('status', ['pending', 'verified'])->sum('total');
        $reservedReturns = (float) $purchase->returns()
            ->whereIn('status', ['pending', 'verified'])->sum('total');

        return max(0, (float) $purchase->total - $reservedPayments - $reservedReturns);
    }

    /** Fungsi validasiNominal() dari class diagram. */
    public function validasiNominal(Purchase $purchase, float $amount): void
    {
        if ($amount <= 0 || $amount > $this->cekSaldoHutang($purchase)) {
            throw ValidationException::withMessages([
                'total' => 'Nominal pembayaran harus lebih dari nol dan tidak boleh melebihi sisa utang faktur pembelian.',
            ]);
        }
    }

    /** Fungsi prosesPembayaran() dari class diagram. */
    public function prosesPembayaran(array $data, User $actor): PayablePayment
    {
        return DB::transaction(function () use ($data, $actor): PayablePayment {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($data['purchase_invoice_number']);
            if ($purchase->status !== 'verified') {
                throw ValidationException::withMessages(['purchase_invoice_number' => 'Pembayaran hanya dapat diajukan untuk pembelian yang telah disetujui.']);
            }
            if ($purchase->payment_type !== 'credit') {
                throw ValidationException::withMessages(['purchase_invoice_number' => 'Pembelian tunai tidak memiliki saldo utang.']);
            }
            $reserved = (float) $purchase->payments()->whereIn('status', ['pending', 'verified'])->sum('total');
            $reservedReturns = (float) $purchase->returns()->whereIn('status', ['pending', 'verified'])->sum('total');
            $outstanding = max(0, (float) $purchase->total - $reserved - $reservedReturns);
            if ((float) $data['total'] <= 0 || (float) $data['total'] > $outstanding) {
                throw ValidationException::withMessages(['total' => 'Nominal pembayaran harus lebih dari nol dan tidak boleh melebihi sisa utang faktur pembelian.']);
            }

            return $this->repository->simpanPengajuan([
                ...$data,
                'payment_number' => $this->codes->next('payable_payment'),
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
                'created_by' => $actor->getKey(),
            ]);
        });
    }
}
