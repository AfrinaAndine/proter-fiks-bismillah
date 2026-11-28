<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                if (! Schema::hasColumn('products', 'opening_stock_quantity')) {
                    $table->decimal('opening_stock_quantity', 18, 2)->default(0)->after('stock_quantity');
                }
                if (! Schema::hasColumn('products', 'opening_stock_date')) {
                    $table->date('opening_stock_date')->nullable()->after('opening_stock_quantity');
                }
                if (! Schema::hasColumn('products', 'opening_unit_cost')) {
                    $table->decimal('opening_unit_cost', 18, 6)->nullable()->after('opening_stock_date');
                }
            });
        }

        if (Schema::hasTable('inventory_layers')) {
            if (! Schema::hasColumn('inventory_layers', 'source_type')) {
                Schema::table('inventory_layers', function (Blueprint $table): void {
                    // Layer lama tetap dianggap berasal dari pembelian. Layer
                    // saldo awal produk memakai source_type = opening.
                    $table->string('source_type', 20)->default('purchase')->after('product_code');
                });
            }

            if (Schema::hasColumn('inventory_layers', 'purchase_invoice_number')
                && Schema::getConnection()->getDriverName() !== 'sqlite') {
                // Pada instalasi MySQL lama, pastikan kolom nullable agar layer
                // saldo awal tidak memerlukan nomor faktur pembelian.
                // SQLite mendapat definisi nullable sejak migration 000600;
                // hindari change() pada kolom yang memiliki foreign key karena
                // SQLite grammar tidak mendukung drop foreign key by name.
                Schema::table('inventory_layers', function (Blueprint $table): void {
                    $table->string('purchase_invoice_number')->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory_layers')
            && Schema::hasColumn('inventory_layers', 'source_type')
            && DB::table('inventory_layers')->where('source_type', 'opening')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: layer saldo awal sudah digunakan sebagai data persediaan FIFO. Jangan hapus data tersebut.');
        }

        if (Schema::hasTable('inventory_layers')) {
            if (Schema::hasColumn('inventory_layers', 'purchase_invoice_number')
                && Schema::getConnection()->getDriverName() !== 'sqlite') {
                // MySQL dapat mengembalikan kolom menjadi NOT NULL. Pada SQLite
                // migration awal memang mendefinisikannya nullable untuk
                // mendukung layer saldo awal tanpa rebuild/drop foreign key.
                Schema::table('inventory_layers', function (Blueprint $table): void {
                    $table->string('purchase_invoice_number')->nullable(false)->change();
                });
            }

            if (Schema::hasColumn('inventory_layers', 'source_type')) {
                Schema::table('inventory_layers', function (Blueprint $table): void {
                    $table->dropColumn('source_type');
                });
            }
        }

        if (Schema::hasTable('products')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('products', 'opening_stock_quantity') ? 'opening_stock_quantity' : null,
                Schema::hasColumn('products', 'opening_stock_date') ? 'opening_stock_date' : null,
                Schema::hasColumn('products', 'opening_unit_cost') ? 'opening_unit_cost' : null,
            ]));

            if ($columns !== []) {
                Schema::table('products', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
