<?php

namespace App\Services;

use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceivablePaymentService
{
    public function __construct(private readonly CodeGeneratorService $codes) {}

    public function prosesPembayaran(array $data, User $actor): ReceivablePayment
    {
        return DB::transaction(function () use ($data, $actor): ReceivablePayment {
            $sale = Sale::query()->lockForUpdate()->findOrFail($data['sale_id']);

            if ($sale->status !== 'verified') {
                throw ValidationException::withMessages(['sale_id' => 'Pembayaran hanya dapat dicatat untuk penjualan yang telah disetujui.']);
            }
            if ($sale->payment_type !== 'credit') {
                throw ValidationException::withMessages(['sale_id' => 'Penjualan tunai tidak memiliki saldo piutang.']);
            }

            $reserved = (float) $sale->payments()->whereIn('status', ['pending', 'verified'])->sum('total');
            $reservedReturns = (float) $sale->returns()->whereIn('status', ['pending', 'verified'])->sum('total');
            $outstanding = max(0, (float) $sale->total - $reserved - $reservedReturns);
            $amount = (float) $data['total'];

            if ($amount <= 0 || $amount > $outstanding) {
                throw ValidationException::withMessages(['total' => 'Nominal pembayaran harus lebih dari nol dan tidak melebihi saldo piutang yang belum dibayar.']);
            }

            return ReceivablePayment::create([
                'payment_number' => $this->codes->next('receivable_payment'),
                'sale_id' => $sale->getKey(),
                'transaction_date' => $data['transaction_date'],
                'total' => $amount,
                'status' => 'pending',
                'created_by' => $actor->getKey(),
            ]);
        });
    }
}
