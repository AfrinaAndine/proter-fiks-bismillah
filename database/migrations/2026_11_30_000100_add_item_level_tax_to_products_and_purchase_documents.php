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
            $table->boolean('is_taxable')->default(true)->after('unit_price');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->boolean('is_taxable')->default(true)->after('subtotal');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('is_taxable');
        });

        Schema::table('purchase_return_details', function (Blueprint $table) {
            $table->boolean('is_taxable')->default(true)->after('subtotal');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('is_taxable');
        });

        // Baris lama dianggap kena PPN; PPN header dibagi proporsional agar
        // jumlah tax_amount per baris tetap sama dengan PPN faktur.
        DB::table('purchases')->where('tax_amount', '>', 0)->orderBy('invoice_number')->chunk(200, function ($purchases): void {
            foreach ($purchases as $purchase) {
                $details = DB::table('purchase_details')
                    ->where('purchase_invoice_number', $purchase->invoice_number)
                    ->orderBy('id')
                    ->get();

                $subtotal = (float) $details->sum('subtotal');
                if ($subtotal <= 0) {
                    continue;
                }

                $allocated = 0.0;
                $lastIndex = $details->count() - 1;
                foreach ($details as $index => $detail) {
                    $isLast = $index === $lastIndex;
                    $share = $isLast
                        ? round((float) $purchase->tax_amount - $allocated, 2)
                        : round((float) $purchase->tax_amount * ((float) $detail->subtotal / $subtotal), 2);
                    $allocated += $share;

                    DB::table('purchase_details')->where('id', $detail->id)->update(['tax_amount' => $share]);
                }
            }
        });

        DB::table('purchase_returns')->where('tax_amount', '>', 0)->orderBy('return_number')->chunk(200, function ($returns): void {
            foreach ($returns as $return) {
                $details = DB::table('purchase_return_details')
                    ->where('purchase_return_number', $return->return_number)
                    ->orderBy('id')
                    ->get();

                $subtotal = (float) $details->sum('subtotal');
                if ($subtotal <= 0) {
                    continue;
                }

                $allocated = 0.0;
                $lastIndex = $details->count() - 1;
                foreach ($details as $index => $detail) {
                    $isLast = $index === $lastIndex;
                    $share = $isLast
                        ? round((float) $return->tax_amount - $allocated, 2)
                        : round((float) $return->tax_amount * ((float) $detail->subtotal / $subtotal), 2);
                    $allocated += $share;

                    DB::table('purchase_return_details')->where('id', $detail->id)->update(['tax_amount' => $share]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('is_taxable'));
        Schema::table('purchase_details', fn (Blueprint $table) => $table->dropColumn(['is_taxable', 'tax_amount']));
        Schema::table('purchase_return_details', fn (Blueprint $table) => $table->dropColumn(['is_taxable', 'tax_amount']));
    }
};
