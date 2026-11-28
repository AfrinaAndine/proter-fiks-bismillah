<?php

namespace App\Repositories;

use App\Models\PayablePayment;

class PayablePaymentRepository
{
    /** Simpan pengajuan pembayaran utang. */
    public function simpanPengajuan(array $paymentData): PayablePayment
    {
        return PayablePayment::create($paymentData);
    }
}
