<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Dinonaktifkan agar kode transaksi pendek tidak diubah menjadi 20 digit.
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
