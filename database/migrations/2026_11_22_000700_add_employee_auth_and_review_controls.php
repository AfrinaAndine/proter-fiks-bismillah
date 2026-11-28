<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_sequences', function (Blueprint $table) {
            $table->string('sequence_key')->primary();
            $table->decimal('next_value', 20, 0)->default(1);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->string('employee_code')->primary();
            $table->string('name');
            $table->string('company_email')->unique();
            $table->string('phone_number')->nullable();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_change_logs', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_type');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->timestamps();
            $table->foreign('employee_code')->references('employee_code')->on('employees')->cascadeOnUpdate()->restrictOnDelete();
        });

        foreach (['purchases', 'sales', 'purchase_returns', 'sale_returns', 'payable_payments', 'receivable_payments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['receivable_payments', 'payable_payments', 'sale_returns', 'purchase_returns', 'sales', 'purchases'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn(['reviewed_at', 'rejection_reason']);
            });
        }
        Schema::dropIfExists('employee_change_logs');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('code_sequences');
    }
};
