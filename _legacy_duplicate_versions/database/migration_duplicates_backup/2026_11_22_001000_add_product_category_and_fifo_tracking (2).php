<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'category')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('category', 120)->default('Belum Ditentukan')->after('name');
            });
        }

        foreach (['purchase_return_details', 'sale_return_details'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'unit_cost')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->decimal('unit_cost', 18, 6)->nullable();
                    $table->decimal('cost_subtotal', 18, 2)->nullable();
                });
            }
        }

        // Tingkatkan presisi biaya per unit agar pembagian biaya pembelian
        // terhadap kuantitas tidak kehilangan terlalu banyak desimal.
        foreach ([
            'purchase_details' => 'unit_cost',
            'sale_details' => 'unit_cost',
            'inventory_layers' => 'unit_cost',
        ] as $tableName => $columnName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, $columnName)) {
                Schema::table($tableName, fn (Blueprint $table) => $table->decimal($columnName, 18, 6)->nullable()->change());
            }
        }

        if (! Schema::hasTable('inventory_layer_consumptions')) {
            Schema::create('inventory_layer_consumptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_detail_id')->constrained('sale_details')->restrictOnDelete();
                $table->foreignId('inventory_layer_id')->constrained('inventory_layers')->restrictOnDelete();
                $table->decimal('quantity', 18, 2);
                $table->decimal('returned_quantity', 18, 2)->default(0);
                $table->decimal('unit_cost', 18, 6);
                $table->timestamps();
                $table->unique(['sale_detail_id', 'inventory_layer_id'], 'fifo_sale_layer_unique');
                $table->index(['inventory_layer_id', 'returned_quantity'], 'fifo_layer_returned_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_layer_consumptions');

        foreach (['purchase_return_details', 'sale_return_details'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'unit_cost')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['unit_cost', 'cost_subtotal']);
                });
            }
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'category')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('category'));
        }
    }
};
