<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Migration historis dipertahankan agar urutan migration lama tetap utuh.
     * VOGILE tidak lagi menggunakan kolom system_key; instalasi baru tidak
     * membuat kolom tersebut. Database lama dibersihkan oleh migration 000500.
     */
    public function up(): void
    {
        // Sengaja kosong: pemetaan jurnal menggunakan nama akun pada Master COA.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema pada migration ini.
    }
};
