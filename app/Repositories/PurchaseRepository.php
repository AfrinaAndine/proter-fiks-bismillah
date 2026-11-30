<?php

namespace App\Repositories;

use App\Models\Purchase;

class PurchaseRepository
{
    /** Simpan transaksi pembelian beserta detailnya. */
    public function simpanTransaksi(array $purchaseData, array $details): Purchase
    {
        $purchase = Purchase::create($purchaseData);
        $purchase->details()->createMany($details);

        return $purchase->load('details.product', 'details.tax');
    }
}
