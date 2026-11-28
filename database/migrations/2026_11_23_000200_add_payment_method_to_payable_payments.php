<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payable_payments') && ! Schema::hasColumn('payable_payments', 'payment_method')) {
            Schema::table('payable_payments', function (Blueprint $table): void {
                // Data lama dianggap dibayar melalui Kas (1101); pilihan baru dapat Kas atau Bank.
                $table->string('payment_method', 20)->default('cash')->after('transaction_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payable_payments') && Schema::hasColumn('payable_payments', 'payment_method')) {
            Schema::table('payable_payments', function (Blueprint $table): void {
                $table->dropColumn('payment_method');
            });
        }
    }
};
