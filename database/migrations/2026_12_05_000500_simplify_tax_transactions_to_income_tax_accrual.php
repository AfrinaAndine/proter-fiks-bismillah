<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Transaksi Pajak disederhanakan menjadi beban PPh Badan terutang saja.
 * Menambah kolom laba sebelum pajak & tarif (bila belum ada) dan menghapus
 * akun "PPh Pasal 25 Dibayar di Muka" bila belum pernah dijurnal.
 * Database baru: tidak ada perubahan selain memastikan struktur.
 */
return new class extends Migration
{
    public function up(): void
    {
        TaxTransactionSchema::ensure();

        $code = DB::table('chart_of_accounts')->where('name', 'PPh Pasal 25 Dibayar di Muka')->value('code');
        if ($code !== null
            && ! DB::table('journal_entries')->where('account_code', $code)->exists()
            && ! DB::table('tax_transactions')->where('debit_account_code', $code)->orWhere('credit_account_code', $code)->exists()) {
            DB::table('chart_of_accounts')->where('code', $code)->delete();
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
