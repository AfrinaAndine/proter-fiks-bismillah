<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchases', 'receipt_path')) {
            Schema::table('purchases', function (Blueprint $table): void {
                $table->string('receipt_path')->nullable()->after('total');
            });
        }

        if (! Schema::hasColumn('purchases', 'receipt_original_name')) {
            Schema::table('purchases', function (Blueprint $table): void {
                $table->string('receipt_original_name', 255)->nullable()->after('receipt_path');
            });
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['receipt_path', 'receipt_original_name'],
            fn (string $column): bool => Schema::hasColumn('purchases', $column),
        ));

        if ($columns !== []) {
            Schema::table('purchases', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
