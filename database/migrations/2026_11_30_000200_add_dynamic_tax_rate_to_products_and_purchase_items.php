<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(11)->after('is_taxable');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(0)->after('is_taxable');
        });

        Schema::table('purchase_return_details', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(0)->after('is_taxable');
        });

        DB::table('products')->update([
            'tax_rate' => DB::raw('CASE WHEN is_taxable = 1 THEN 11.00 ELSE 0.00 END'),
        ]);

        DB::table('purchases')->orderBy('invoice_number')->chunk(200, function ($purchases): void {
            foreach ($purchases as $purchase) {
                $headerRate = (float) $purchase->tax_rate;
                $details = DB::table('purchase_details')
                    ->where('purchase_invoice_number', $purchase->invoice_number)
                    ->orderBy('id')
                    ->get();

                foreach ($details as $detail) {
                    $rate = $detail->is_taxable && ((float) $detail->tax_amount > 0 || $headerRate > 0)
                        ? $headerRate
                        : 0.0;

                    DB::table('purchase_details')->where('id', $detail->id)->update(['tax_rate' => $rate]);
                }
            }
        });

        DB::table('purchase_returns')->orderBy('return_number')->chunk(200, function ($returns): void {
            foreach ($returns as $return) {
                $headerRate = (float) $return->tax_rate;
                $details = DB::table('purchase_return_details')
                    ->where('purchase_return_number', $return->return_number)
                    ->orderBy('id')
                    ->get();

                foreach ($details as $detail) {
                    $rate = $detail->is_taxable && ((float) $detail->tax_amount > 0 || $headerRate > 0)
                        ? $headerRate
                        : 0.0;

                    DB::table('purchase_return_details')->where('id', $detail->id)->update(['tax_rate' => $rate]);
                }
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_tax_rate_range CHECK (tax_rate BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE purchase_details ADD CONSTRAINT purchase_details_tax_rate_range CHECK (tax_rate BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE purchase_return_details ADD CONSTRAINT purchase_return_details_tax_rate_range CHECK (tax_rate BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE purchase_return_details DROP CHECK purchase_return_details_tax_rate_range');
            DB::statement('ALTER TABLE purchase_details DROP CHECK purchase_details_tax_rate_range');
            DB::statement('ALTER TABLE products DROP CHECK products_tax_rate_range');
        }

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('tax_rate'));
        Schema::table('purchase_details', fn (Blueprint $table) => $table->dropColumn('tax_rate'));
        Schema::table('purchase_return_details', fn (Blueprint $table) => $table->dropColumn('tax_rate'));
    }
};
