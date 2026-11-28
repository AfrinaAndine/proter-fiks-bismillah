<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->string('tax_mode')->default('exclusive')->after('total');
            $table->decimal('taxable_amount', 18, 2)->default(0)->after('tax_mode');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('taxable_amount');
            $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_rate');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->string('tax_mode')->default('exclusive')->after('total');
            $table->decimal('taxable_amount', 18, 2)->default(0)->after('tax_mode');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('taxable_amount');
            $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_rate');
        });

        // Data retur lama tersimpan sebagai nilai barang tanpa kolom PPN.
        // Pertahankan nilainya sebagai DPP historis dan jangan mengarang PPN.
        DB::table('purchase_returns')->update(['taxable_amount' => DB::raw('total'), 'tax_rate' => 0, 'tax_amount' => 0]);
        DB::table('sale_returns')->update(['taxable_amount' => DB::raw('total'), 'tax_rate' => 0, 'tax_amount' => 0]);
    }

    public function down(): void
    {
        Schema::table('sale_returns', fn (Blueprint $table) => $table->dropColumn(['tax_mode', 'taxable_amount', 'tax_rate', 'tax_amount']));
        Schema::table('purchase_returns', fn (Blueprint $table) => $table->dropColumn(['tax_mode', 'taxable_amount', 'tax_rate', 'tax_amount']));
    }
};
