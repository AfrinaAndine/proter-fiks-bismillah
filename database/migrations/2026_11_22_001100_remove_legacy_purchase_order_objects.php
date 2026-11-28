<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchases') && Schema::hasColumn('purchases', 'purchase_order_id')) {
            foreach (Schema::getForeignKeys('purchases') as $foreignKey) {
                if (in_array('purchase_order_id', $foreignKey['columns'] ?? [], true)) {
                    Schema::table('purchases', function (Blueprint $table) use ($foreignKey) {
                        $table->dropForeign($foreignKey['columns']);
                    });
                }
            }

            Schema::table('purchases', function (Blueprint $table) {
                $table->dropColumn('purchase_order_id');
            });
        }

        if (Schema::hasTable('purchase_order_details')) {
            Schema::drop('purchase_order_details');
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::drop('purchase_orders');
        }

        // Pastikan pembelian langsung memiliki relasi supplier, termasuk pada
        // database yang pernah menjalankan versi migrasi sebelumnya.
        if (Schema::hasTable('purchases')
            && Schema::hasTable('suppliers')
            && ! Schema::hasColumn('purchases', 'supplier_code')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->string('supplier_code', 23)->nullable();
                $table->foreign('supplier_code')
                    ->references('supplier_code')->on('suppliers')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Modul Purchase Order dihapus secara permanen dari rancangan VOGILE.
    }
};
