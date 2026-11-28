<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chart_of_accounts') || ! Schema::hasColumn('chart_of_accounts', 'system_key')) {
            return;
        }

        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            // system_key lama dibuat dengan unique index oleh migration 000400.
            $table->dropUnique(['system_key']);
            $table->dropColumn('system_key');
        });
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan system_key. Desain VOGILE final memakai
        // satu sumber akun, yaitu chart_of_accounts, tanpa identitas tambahan.
    }
};
