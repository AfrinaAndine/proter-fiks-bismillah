<?php

use App\Services\CodeGeneratorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode transaksi sempat dibuat tanpa nol di depan (mis. PJ-3), padahal data lama
 * memakai 20 digit (PJ-00000000000000000001). Migration ini menyeragamkan kode
 * transaksi yang MASIH PENDING dan belum punya jurnal menjadi 20 digit.
 * Tabel rinci ikut berubah lewat foreign key ON UPDATE CASCADE. Transaksi yang sudah
 * diverifikasi/berjurnal, atau yang gagal diubah, dibiarkan apa adanya.
 */
return new class extends Migration
{
    private const TARGETS = [
        ['sales', 'id', 'sale'],
        ['purchases', 'invoice_number', 'purchase'],
        ['sale_returns', 'return_number', 'sale_return'],
        ['purchase_returns', 'return_number', 'purchase_return'],
        ['payable_payments', 'payment_number', 'payable_payment'],
        ['receivable_payments', 'payment_number', 'receivable_payment'],
        ['operational_expenses', 'id', 'operational_expense'],
        ['tax_transactions', 'id', 'tax_transaction'],
    ];

    public function up(): void
    {
        $prefixes = CodeGeneratorService::prefixes();

        foreach (self::TARGETS as [$table, $column, $type]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || ! Schema::hasColumn($table, 'status')) {
                continue;
            }
            $prefix = $prefixes[$type];

            $codes = DB::table($table)->where('status', 'pending')->where($column, 'like', $prefix.'%')->pluck($column);
            foreach ($codes as $code) {
                $number = substr((string) $code, strlen($prefix));
                if (! preg_match('/^\d{1,19}$/', $number)) {
                    continue; // sudah 20 digit atau format lain
                }
                $padded = CodeGeneratorService::format($prefix, $number);
                if (DB::table($table)->where($column, $padded)->exists()
                    || DB::table('journal_entries')->where('source_id', $code)->exists()) {
                    continue;
                }

                try {
                    DB::transaction(fn () => DB::table($table)->where($column, $code)->update([$column => $padded]));
                } catch (\Throwable) {
                    // Dibiarkan jika ada relasi yang tidak bisa ikut berubah.
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan.
    }
};
