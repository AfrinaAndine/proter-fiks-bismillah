<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->string('invoice_number')->primary();
            $table->date('transaction_date');
            $table->decimal('total', 18, 2)->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_details', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_invoice_number');
            $table->string('product_code');
            $table->decimal('quantity', 18, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
            $table->foreign('purchase_invoice_number')->references('invoice_number')->on('purchases')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('product_code')->references('code')->on('products')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('customer_id');
            $table->date('transaction_date');
            $table->decimal('total', 18, 2)->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('sale_details', function (Blueprint $table) {
            $table->id();
            $table->string('sale_id');
            $table->string('product_code');
            $table->decimal('quantity', 18, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('product_code')->references('code')->on('products')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->string('return_number')->primary();
            $table->string('purchase_invoice_number');
            $table->date('transaction_date');
            $table->string('reason');
            $table->decimal('total', 18, 2)->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('purchase_invoice_number')->references('invoice_number')->on('purchases')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('purchase_return_details', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_return_number');
            $table->string('product_code');
            $table->decimal('quantity', 18, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
            $table->foreign('purchase_return_number')->references('return_number')->on('purchase_returns')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('product_code')->references('code')->on('products')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->string('return_number')->primary();
            $table->string('sale_id');
            $table->date('transaction_date');
            $table->string('reason');
            $table->decimal('total', 18, 2)->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('sale_return_details', function (Blueprint $table) {
            $table->id();
            $table->string('sale_return_number');
            $table->string('product_code');
            $table->decimal('quantity', 18, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
            $table->foreign('sale_return_number')->references('return_number')->on('sale_returns')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('product_code')->references('code')->on('products')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_details');
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('purchase_return_details');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('sale_details');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('purchase_details');
        Schema::dropIfExists('purchases');
    }
};
