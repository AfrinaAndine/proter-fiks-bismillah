<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembersihan untuk database yang sempat menjalankan versi uji coba Transaksi
 * Pajak umum (PPN/PPh 21/PPh 23/PBB/PKB): tabel transaksi pajak dibuat ulang
 * khusus PPh Badan, dan akun COA yang tidak dipakai lagi (Utang PPh 21,
 * Utang PPh 23, Beban PBB, Beban PKB) dihapus bila belum pernah dijurnal.
 * Database baru: migration ini tidak mengubah apa pun.
 */
return new class extends Migration
{
    private const UNUSED_ACCOUNTS = ['Utang PPh Pasal 21', 'Utang PPh Pasal 23', 'Beban PBB', 'Beban PKB'];

    public function up(): void
    {
        if (Schema::hasTable('tax_transactions') && ! Schema::hasColumn('tax_transactions', 'transaction_type')) {
            if (DB::table('tax_transactions')->exists()) {
                throw new RuntimeException('Tabel tax_transactions versi uji coba sebelumnya masih berisi data. Hapus transaksi uji coba tersebut (dan jurnalnya, source_type = tax_transaction) sebelum migrate.');
            }
            Schema::drop('tax_transactions');
        }

        TaxTransactionSchema::ensure();

        foreach (self::UNUSED_ACCOUNTS as $name) {
            $code = DB::table('chart_of_accounts')->where('name', $name)->value('code');
            if ($code !== null && ! DB::table('journal_entries')->where('account_code', $code)->exists()) {
                DB::table('chart_of_accounts')->where('code', $code)->delete();
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
