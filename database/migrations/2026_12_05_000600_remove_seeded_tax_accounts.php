<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun COA pajak tidak lagi dibuat otomatis: pengguna menginput sendiri lewat Master COA.
 * Migration ini menghapus akun pajak yang sempat ditambahkan revisi sebelumnya
 * (dicocokkan kode + nama), hanya jika akun belum pernah dipakai jurnal / transaksi.
 */
return new class extends Migration
{
    private const SEEDED_ACCOUNTS = [
        '1108' => 'PPh Pasal 25 Dibayar di Muka',
        '2106' => 'Utang PPh Badan',
        '2107' => 'Utang PPh Pasal 21',
        '2108' => 'Utang PPh Pasal 23',
        '6111' => 'Beban PBB',
        '6112' => 'Beban PKB',
        '8101' => 'Beban Pajak Penghasilan',
    ];

    public function up(): void
    {
        foreach (self::SEEDED_ACCOUNTS as $code => $name) {
            if (! DB::table('chart_of_accounts')->where('code', $code)->where('name', $name)->exists()) {
                continue;
            }
            if (DB::table('journal_entries')->where('account_code', $code)->exists()) {
                continue;
            }
            if (Schema::hasTable('tax_transactions')
                && DB::table('tax_transactions')->where(fn ($q) => $q->where('debit_account_code', $code)->orWhere('credit_account_code', $code))->exists()) {
                continue;
            }

            try {
                DB::table('chart_of_accounts')->where('code', $code)->where('name', $name)->delete();
            } catch (QueryException) {
                // Masih dipakai tabel lain: biarkan, bisa dinonaktifkan manual di Master COA.
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: akun pajak diinput sendiri lewat Master COA.
    }
};
