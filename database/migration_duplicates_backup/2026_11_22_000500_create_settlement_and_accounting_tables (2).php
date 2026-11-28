<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payable_payments', function (Blueprint $table) {
            $table->string('payment_number')->primary();
            $table->string('purchase_invoice_number');
            $table->date('transaction_date');
            $table->decimal('total', 18, 2);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('purchase_invoice_number')->references('invoice_number')->on('purchases')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('receivable_payments', function (Blueprint $table) {
            $table->string('payment_number')->primary();
            $table->string('sale_id');
            $table->date('transaction_date');
            $table->decimal('total', 18, 2);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('operational_expenses', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('account_code');
            $table->string('name');
            $table->date('transaction_date');
            $table->decimal('total', 18, 2);
            $table->string('status')->default('recorded');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->string('source_id');
            $table->string('account_code');
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->string('description');
            $table->date('entry_date');
            $table->timestamps();
            $table->index(['source_type', 'source_id']);
            $table->foreign('account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('operational_expenses');
        Schema::dropIfExists('receivable_payments');
        Schema::dropIfExists('payable_payments');
    }
};
