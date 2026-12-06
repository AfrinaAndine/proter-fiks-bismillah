<?php

namespace App\Services;

use App\Models\CodeSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CodeGeneratorService
{
    private const PREFIXES = [
        'sale' => 'PJ-',
        'purchase' => 'PM-',
        'sale_return' => 'RJ-',
        'purchase_return' => 'RM-',
        'payable_payment' => 'PH-',
        'receivable_payment' => 'PP-',
        'operational_expense' => 'BO-',
        'tax_transaction' => 'TP-',
        'customer' => 'PL-',
        'supplier' => 'VD-',
        'product' => 'BR-',
        'employee' => 'KY-',
    ];

    public const DIGITS = 20;

    public static function prefixes(): array
    {
        return self::PREFIXES;
    }

    public static function format(string $prefix, string|int $number): string
    {
        return $prefix.str_pad((string) $number, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Membentuk prefix + nomor urut dengan counter yang dikunci dalam transaksi. */
    public function next(string $type): string
    {
        $prefix = self::PREFIXES[$type] ?? throw new RuntimeException("Jenis kode [$type] tidak terdaftar.");

        return DB::transaction(function () use ($type, $prefix): string {
            $now = now();

            // Pastikan baris counter tersedia sebelum dikunci untuk menghindari
            // dua proses membuat baris sequence yang sama secara bersamaan.
            DB::table('code_sequences')->insertOrIgnore([
                'sequence_key' => $type,
                'next_value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = CodeSequence::query()->lockForUpdate()->findOrFail($type);
            $number = (string) $sequence->next_value;

            if (! preg_match('/^\d{1,20}$/', $number) || $number === '99999999999999999999') {
                throw new RuntimeException("Counter kode [$type] telah mencapai batas atau tidak valid.");
            }

            $sequence->increment('next_value');

            // Format resmi: prefix + 20 digit nomor urut, contoh PJ-00000000000000000001.
            return self::format($prefix, $number);
        });
    }

    /**
     * Membuat nomor faktur penjualan otomatis dengan pola contoh perusahaan:
     * 26026374 - 21. Nilai awal adalah nomor berikutnya setelah contoh tersebut.
     * Counter disimpan di code_sequences agar aman terhadap input bersamaan.
     */
    public function nextReceiptNumber(): string
    {
        return DB::transaction(function (): string {
            $sequenceKey = 'receipt';
            $suffix = (string) config('vogile_receipt.suffix', '21');
            $initialNumber = (int) config('vogile_receipt.sequence_start', 26026375);
            $latestExisting = (int) DB::table('sales')
                ->whereNotNull('receipt_number')
                ->pluck('receipt_number')
                ->map(function ($value) use ($suffix): int {
                    if (preg_match('/^(\\d{8})\\s*-\\s*'.preg_quote($suffix, '/').'$/', trim((string) $value), $matches)) {
                        return (int) $matches[1];
                    }
                    return 0;
                })
                ->max();

            $startAt = max($initialNumber, $latestExisting + 1);
            $now = now();

            DB::table('code_sequences')->insertOrIgnore([
                'sequence_key' => $sequenceKey,
                'next_value' => $startAt,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = CodeSequence::query()->lockForUpdate()->findOrFail($sequenceKey);
            $number = max((int) $sequence->next_value, $startAt);

            if ($number > 99999999) {
                throw new RuntimeException('Nomor faktur telah mencapai batas 8 digit.');
            }

            $receiptNumber = str_pad((string) $number, 8, '0', STR_PAD_LEFT).' - '.$suffix;

            while (DB::table('sales')->where('receipt_number', $receiptNumber)->exists()) {
                $number++;
                if ($number > 99999999) {
                    throw new RuntimeException('Nomor faktur telah mencapai batas 8 digit.');
                }
                $receiptNumber = str_pad((string) $number, 8, '0', STR_PAD_LEFT).' - '.$suffix;
            }

            $sequence->update(['next_value' => $number + 1]);

            return $receiptNumber;
        });
    }

}
