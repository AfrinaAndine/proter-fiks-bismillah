<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales')) {
            if (! Schema::hasColumn('sales', 'receipt_number')) {
                Schema::table('sales', function (Blueprint $table): void {
                    $table->string('receipt_number', 40)->nullable();
                    $table->unique('receipt_number', 'sales_receipt_number_unique');
                });
            }

            if (! Schema::hasColumn('sales', 'sales_discount')) {
                Schema::table('sales', function (Blueprint $table): void {
                    $table->decimal('sales_discount', 18, 2)->default(0)->after('tax_amount');
                });
            }
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'unit')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('unit', 40)->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'unit')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('unit'));
        }

        if (Schema::hasTable('sales')) {
            if (Schema::hasColumn('sales', 'receipt_number')) {
                Schema::table('sales', function (Blueprint $table): void {
                    $table->dropUnique('sales_receipt_number_unique');
                    $table->dropColumn('receipt_number');
                });
            }

            if (Schema::hasColumn('sales', 'sales_discount')) {
                Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('sales_discount'));
            }
        }
    }
};
