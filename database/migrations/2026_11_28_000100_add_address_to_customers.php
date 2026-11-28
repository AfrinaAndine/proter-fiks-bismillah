<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'address')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->text('address')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'address')) {
            Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('address'));
        }
    }
};
