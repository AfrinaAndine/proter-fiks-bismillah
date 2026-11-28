<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pemetaan jurnal sekarang berada pada config/vogile_journal.php.
        // Hapus tabel lama jika pernah dibuat oleh migration sebelumnya.
        Schema::dropIfExists('transaction_account_mappings');
    }

    public function down(): void
    {
        // Sengaja tidak membuat ulang tabel mapping; konfigurasi jurnal
        // merupakan bagian dari kode program, bukan data master database.
    }
};
