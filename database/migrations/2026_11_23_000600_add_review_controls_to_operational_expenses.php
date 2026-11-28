<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('operational_expenses') && ! Schema::hasColumn('operational_expenses', 'reviewed_by')) {
            Schema::table('operational_expenses', function (Blueprint $table): void {
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('operational_expenses') && Schema::hasColumn('operational_expenses', 'reviewed_by')) {
            Schema::table('operational_expenses', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn(['reviewed_at', 'rejection_reason']);
            });
        }
    }
};
