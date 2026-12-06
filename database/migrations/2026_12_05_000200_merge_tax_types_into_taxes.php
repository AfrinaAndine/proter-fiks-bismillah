<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembersihan untuk database yang sempat menjalankan versi uji coba dengan
 * master terpisah "Jenis Pajak" (tabel tax_types): tabel tersebut dan tabel
 * transaksi pajak versi lama dihapus, lalu struktur terbaru dibuat.
 * Database baru: migration ini tidak mengubah apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tax_types')) {
            if (Schema::hasTable('tax_transactions') && Schema::hasColumn('tax_transactions', 'tax_type_id')) {
                if (DB::table('tax_transactions')->exists()) {
                    throw new RuntimeException('Tabel tax_transactions versi lama sudah berisi data. Hapus/arsipkan transaksi uji coba tersebut sebelum migrate.');
                }
                Schema::drop('tax_transactions');
            }
            Schema::drop('tax_types');
            TaxTransactionSchema::ensure();
        }

        if (Schema::hasTable('permissions')) {
            \Spatie\Permission\Models\Permission::query()->where('name', 'tax-types.manage')->delete();
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
