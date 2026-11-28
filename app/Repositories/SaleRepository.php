<?php

namespace App\Repositories;

use App\Models\Sale;

class SaleRepository
{
    /** Simpan transaksi penjualan beserta detailnya. */
    public function simpanTransaksi(array $saleData, array $details): Sale
    {
        $sale = Sale::create($saleData);
        $sale->details()->createMany($details);

        return $sale->load('details.product', 'customer');
    }
}
