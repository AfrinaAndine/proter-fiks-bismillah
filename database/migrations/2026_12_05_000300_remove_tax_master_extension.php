<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembersihan untuk database yang sempat menjalankan versi uji coba di mana
 * jenis pajak Transaksi Pajak disimpan di Master Pajak (taxes):
 * - transaksi pajak tidak lagi terhubung ke Master Pajak (kolom tax_id dihapus),
 * - baris Master Pajak khusus Transaksi Pajak dihapus,
 * - kolom tambahan pada taxes dihapus sehingga Master Pajak kembali seperti semula
 *   (hanya tarif PPN barang).
 * Database baru: migration ini tidak mengubah apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tax_transactions') && Schema::hasColumn('tax_transactions', 'tax_id')) {
            if (DB::table('tax_transactions')->exists()) {
                Schema::table('tax_transactions', function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('tax_id');
                });
            } else {
                Schema::drop('tax_transactions');
                TaxTransactionSchema::ensure();
            }
        }

        if (Schema::hasColumn('taxes', 'journal_pattern')) {
            DB::table('taxes')->whereNotNull('journal_pattern')->delete();
        }

        foreach (['debit_account_code', 'credit_account_code'] as $column) {
            if (Schema::hasColumn('taxes', $column)) {
                Schema::table('taxes', function (Blueprint $table) use ($column): void {
                    $table->dropForeign([$column]);
                });
                Schema::table('taxes', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }

        foreach (['journal_pattern', 'tax_group'] as $column) {
            if (Schema::hasColumn('taxes', $column)) {
                Schema::table('taxes', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
