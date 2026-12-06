<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;

/**
 * Transaksi Pajak mendapat PPh 25 (angsuran bulanan) dan PPh Badan akhir tahun
 * (beban PPh Badan dikurangi PPh 25 yang sudah dibayar, sisanya disetor sebagai PPh 29).
 * Menambah kolom prepaid_account_code & prepaid_amount. Tidak menambah akun COA.
 */
return new class extends Migration
{
    public function up(): void
    {
        TaxTransactionSchema::ensure();
    }

    public function down(): void
    {
        // Kolom dibiarkan: aman dan tidak mengubah data lama.
    }
};
