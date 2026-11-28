<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('operational_expenses') && ! Schema::hasColumn('operational_expenses', 'description')) {
            Schema::table('operational_expenses', function (Blueprint $table): void {
                $table->text('description')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('operational_expenses') && Schema::hasColumn('operational_expenses', 'description')) {
            Schema::table('operational_expenses', function (Blueprint $table): void {
                $table->dropColumn('description');
            });
        }
    }
};
