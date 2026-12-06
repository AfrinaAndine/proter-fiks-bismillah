<?php

use App\Support\TaxTransactionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi Pajak: beban PPh Badan terutang per tahun pajak (nominal otomatis
 * 22% x laba sebelum pajak, dapat dikoreksi). Diinput Kepala Admin,
 * diverifikasi Owner, lalu dijurnal: Dr Beban Pajak Penghasilan / Cr Utang
 * PPh Badan (atau Kas/Bank bila langsung dibayar). Migration ini juga menambah
 * akun COA dan izin. Master Pajak (tarif PPN barang) tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        TaxTransactionSchema::ensure();
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_transactions');
    }
};
