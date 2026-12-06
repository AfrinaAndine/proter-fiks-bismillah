<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jenis transaksi pajak bawaan. Akun dirujuk berdasarkan NAMA akun COA;
 * kode akun diambil dari Master COA saat seeding. Entri yang akunnya belum
 * ada dilewati, dan entri yang kodenya sudah ada tidak ditimpa.
 */
class VogileTaxTypeSeeder extends Seeder
{
    /** Akun COA pajak: [kode, nama, kategori, saldo normal, kelompok, keterangan]. */
    public const ACCOUNTS = [
        ['1108', 'PPh Pasal 25 Dibayar di Muka', 'Aset', 'debit', 'Aset Lancar', 'Angsuran PPh Pasal 25 yang menjadi kredit pajak PPh badan akhir tahun'],
        ['2106', 'Utang PPh Badan', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'PPh badan terutang; sisa kurang bayar disetor sebagai PPh Pasal 29'],
        ['2107', 'Utang PPh Pasal 21', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'PPh 21 yang dipotong dari gaji karyawan dan belum disetor'],
        ['2108', 'Utang PPh Pasal 23', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'PPh 23 yang dipotong dari pembayaran jasa/sewa dan belum disetor'],
        ['6111', 'Beban PBB', 'Beban', 'debit', 'Beban Operasional', 'Pajak Bumi dan Bangunan'],
        ['6112', 'Beban PKB', 'Beban', 'debit', 'Beban Operasional', 'Pajak Kendaraan Bermotor'],
        ['8101', 'Beban Pajak Penghasilan', 'Beban', 'debit', 'Beban Pajak Penghasilan', 'Beban PPh badan tahun berjalan'],
    ];

    /** [kode, nama, kelompok, pola, akun debit, akun kredit (null = Kas/Bank), keterangan] */
    public const TYPES = [
        ['PPN-SETOR', 'PPN - Setor (kompensasi PPN Masukan)', 'PPN', 'ppn_settlement', null, null, 'Dr PPN Keluaran, Cr PPN Masukan, Cr Kas/Bank sebesar kurang bayar.'],
        ['PPH21-POTONG', 'PPh 21 - Pemotongan atas gaji', 'PPh 21', 'simple', 'Beban Gaji', 'Utang PPh Pasal 21', 'Dicatat saat gaji dibayar bersih: PPh 21 yang dipotong menambah beban gaji dan menjadi utang.'],
        ['PPH21-SETOR', 'PPh 21 - Setor', 'PPh 21', 'simple', 'Utang PPh Pasal 21', null, 'Penyetoran PPh 21 yang sudah dipotong.'],
        ['PPH23-POTONG', 'PPh 23 - Pemotongan atas jasa/sewa', 'PPh 23', 'simple', 'Beban Administrasi dan Umum', 'Utang PPh Pasal 23', 'Pilih akun beban jasa/sewa yang sesuai saat input bila berbeda.'],
        ['PPH23-SETOR', 'PPh 23 - Setor', 'PPh 23', 'simple', 'Utang PPh Pasal 23', null, 'Penyetoran PPh 23 yang sudah dipotong.'],
        ['PBB-BAYAR', 'PBB - Pembayaran', 'PBB', 'simple', 'Beban PBB', null, 'Pembayaran Pajak Bumi dan Bangunan.'],
        ['PKB-BAYAR', 'PKB - Pembayaran pajak kendaraan', 'PKB', 'simple', 'Beban PKB', null, 'Pembayaran Pajak Kendaraan Bermotor.'],
        ['PPH25-ANGSURAN', 'PPh 25 - Setor angsuran bulanan', 'PPh 25', 'simple', 'PPh Pasal 25 Dibayar di Muka', null, 'Angsuran PPh 25 dicatat sebagai pajak dibayar di muka.'],
        ['PPHBADAN-TERUTANG', 'PPh Badan - Pengakuan beban PPh terutang', 'PPh 29', 'simple', 'Beban Pajak Penghasilan', 'Utang PPh Badan', 'Akhir tahun: total PPh badan terutang. Laba rugi menampilkan laba setelah pajak.'],
        ['PPH25-KOMPENSASI', 'PPh 25 - Kompensasi ke PPh Badan', 'PPh 25', 'simple', 'Utang PPh Badan', 'PPh Pasal 25 Dibayar di Muka', 'Angsuran PPh 25 setahun dikreditkan ke PPh badan terutang.'],
        ['PPH29-SETOR', 'PPh 29 - Setor kurang bayar PPh Badan', 'PPh 29', 'simple', 'Utang PPh Badan', null, 'Sisa PPh badan setelah dikurangi PPh 25.'],
    ];

    public function run(): void
    {
        $codeOf = fn (?string $name) => $name === null ? null
            : DB::table('chart_of_accounts')->where('name', $name)->value('code');

        foreach (self::TYPES as [$code, $name, $group, $pattern, $debit, $credit, $description]) {
            if (DB::table('tax_types')->where('code', $code)->exists()) {
                continue;
            }
            $debitCode = $codeOf($debit);
            $creditCode = $codeOf($credit);
            if (($debit !== null && ! $debitCode) || ($credit !== null && ! $creditCode)) {
                continue; // Akun COA belum tersedia (misalnya COA belum di-seed).
            }

            DB::table('tax_types')->insert([
                'code' => $code, 'name' => $name, 'tax_group' => $group, 'journal_pattern' => $pattern,
                'debit_account_code' => $debitCode, 'credit_account_code' => $creditCode,
                'description' => $description, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
