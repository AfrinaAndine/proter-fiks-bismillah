<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;

/**
 * Menambahkan akun COA untuk Transaksi Pajak:
 *   1108 PPh 25 Dibayar di Muka (Aset, Aset Lancar)
 *   8101 Beban Pajak Penghasilan (Beban, kelompok "Beban Pajak Penghasilan")
 * Dilewati jika akun dengan nama yang sama sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        TaxTransactionSchema::ensureTaxAccounts();
    }

    public function down(): void
    {
        // Tidak dihapus otomatis: akun bisa sudah dipakai jurnal.
    }
};
