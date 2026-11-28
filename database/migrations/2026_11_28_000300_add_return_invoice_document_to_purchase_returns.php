<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_returns', 'return_invoice_path')) {
            Schema::table('purchase_returns', function (Blueprint $table): void {
                $table->string('return_invoice_path')->nullable()->after('total');
            });
        }

        if (! Schema::hasColumn('purchase_returns', 'return_invoice_original_name')) {
            Schema::table('purchase_returns', function (Blueprint $table): void {
                $table->string('return_invoice_original_name', 255)->nullable()->after('return_invoice_path');
            });
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['return_invoice_path', 'return_invoice_original_name'],
            fn (string $column): bool => Schema::hasColumn('purchase_returns', $column),
        ));

        if ($columns !== []) {
            Schema::table('purchase_returns', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
