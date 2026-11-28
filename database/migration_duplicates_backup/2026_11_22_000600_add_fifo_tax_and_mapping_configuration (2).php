<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            $table->string('account_group')->nullable()->after('normal_balance');
            $table->text('usage_description')->nullable()->after('account_group');
            $table->string('status')->default('draft')->after('usage_description');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_type')->default('cash')->after('transaction_date');
            $table->string('tax_mode')->default('exclusive')->after('payment_type');
            $table->decimal('tax_rate', 5, 2)->default(10)->after('tax_mode');
            $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_rate');
            $table->decimal('shipping_cost', 18, 2)->default(0)->after('tax_amount');
            $table->decimal('purchase_discount', 18, 2)->default(0)->after('shipping_cost');
            $table->date('due_date')->nullable()->after('status');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_type')->default('cash')->after('transaction_date');
            $table->string('tax_mode')->default('exclusive')->after('payment_type');
            $table->decimal('tax_rate', 5, 2)->default(10)->after('tax_mode');
            $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_rate');
            $table->decimal('cash_discount_rate', 5, 2)->default(2)->after('tax_amount');
            $table->date('cash_discount_deadline')->nullable()->after('cash_discount_rate');
            $table->date('due_date')->nullable()->after('cash_discount_deadline');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->decimal('unit_cost', 18, 6)->nullable()->after('unit_price');
        });
        Schema::table('sale_details', function (Blueprint $table) {
            $table->decimal('unit_cost', 18, 6)->nullable()->after('unit_price');
            $table->decimal('cost_subtotal', 18, 2)->nullable()->after('unit_cost');
        });

        Schema::create('inventory_layers', function (Blueprint $table) {
            $table->id();
            $table->string('product_code');
            $table->string('purchase_invoice_number');
            $table->date('received_date');
            $table->decimal('initial_quantity', 18, 2);
            $table->decimal('remaining_quantity', 18, 2);
            $table->decimal('unit_cost', 18, 6);
            $table->timestamps();
            $table->index(['product_code', 'received_date']);
            $table->foreign('product_code')->references('code')->on('products')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('purchase_invoice_number')->references('invoice_number')->on('purchases')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('transaction_account_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_type');
            $table->string('condition_key')->nullable();
            $table->string('debit_account_code')->nullable();
            $table->string('credit_account_code')->nullable();
            $table->json('required_inputs')->nullable();
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['transaction_type', 'status']);
            $table->foreign('debit_account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('credit_account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_account_mappings');
        Schema::dropIfExists('inventory_layers');
        Schema::table('sale_details', fn (Blueprint $table) => $table->dropColumn(['unit_cost', 'cost_subtotal']));
        Schema::table('purchase_details', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn(['payment_type', 'tax_mode', 'tax_rate', 'tax_amount', 'cash_discount_rate', 'cash_discount_deadline', 'due_date']));
        Schema::table('purchases', fn (Blueprint $table) => $table->dropColumn(['payment_type', 'tax_mode', 'tax_rate', 'tax_amount', 'shipping_cost', 'purchase_discount', 'due_date']));
        Schema::table('chart_of_accounts', fn (Blueprint $table) => $table->dropColumn(['account_group', 'usage_description', 'status']));
    }
};
