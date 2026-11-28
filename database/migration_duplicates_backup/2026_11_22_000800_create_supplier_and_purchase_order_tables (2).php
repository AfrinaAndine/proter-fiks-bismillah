<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->string('supplier_code', 23)->primary();
                $table->string('name');
                $table->string('company_email')->nullable()->unique();
                $table->string('phone_number', 30)->nullable();
                $table->text('address')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Tabel supplier merupakan master data, hanya dihapus saat rollback migrasi ini.
        Schema::dropIfExists('suppliers');
    }
};
