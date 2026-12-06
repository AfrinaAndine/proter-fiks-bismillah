<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Seed hanya data Master COA; tidak menyimpan identitas/mapping teknis tambahan. */
class VogileCoaSeeder extends Seeder
{
    /** Daftar akun COA bawaan: [kode, nama, kategori, saldo normal, kelompok, keterangan, status]. */
    public static function accounts(): array
    {
        return [
            ['1101', 'Kas', 'Aset', 'debit', 'Aset Lancar', 'Penerimaan dan pengeluaran kas tunai', 'active'],
            ['1102', 'Bank', 'Aset', 'debit', 'Aset Lancar', 'Penerimaan dan pengeluaran melalui rekening bank', 'active'],
            ['1103', 'Piutang Usaha', 'Aset', 'debit', 'Aset Lancar', 'Tagihan kepada pelanggan atas penjualan kredit', 'active'],
            ['1104', 'Persediaan Barang Dagang', 'Aset', 'debit', 'Aset Lancar', 'Persediaan barang untuk dijual; asumsi pencatatan perpetual dan FIFO', 'active'],
            ['1105', 'Uang Muka Pembelian', 'Aset', 'debit', 'Aset Lancar', 'Pembayaran di muka kepada pemasok jika digunakan', 'active'],
            ['1106', 'Beban Dibayar di Muka', 'Aset', 'debit', 'Aset Lancar', 'Pembayaran beban untuk periode mendatang', 'active'],
            ['1107', 'PPN Masukan', 'Aset', 'debit', 'Aset Lancar', 'PPN atas pembelian yang dicatat terpisah dari DPP; penggunaan sebagai pajak masukan mengikuti kebijakan perusahaan', 'active'],
            ['1108', 'PPh 25 Dibayar di Muka', 'Aset', 'debit', 'Aset Lancar', 'Angsuran PPh 25 yang dikompensasikan pada PPh Badan akhir tahun', 'active'],
            ['1201', 'Peralatan', 'Aset', 'debit', 'Aset Tidak Lancar', 'Peralatan milik perusahaan jika ada', 'active'],
            ['1202', 'Akumulasi Penyusutan Peralatan', 'Kontra Aset', 'credit', 'Aset Tidak Lancar', 'Akumulasi penyusutan peralatan', 'active'],
            ['1203', 'Kendaraan', 'Aset', 'debit', 'Aset Tidak Lancar', 'Kendaraan milik perusahaan jika ada', 'active'],
            ['1204', 'Akumulasi Penyusutan Kendaraan', 'Kontra Aset', 'credit', 'Aset Tidak Lancar', 'Akumulasi penyusutan kendaraan', 'active'],
            ['2101', 'Utang Usaha', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Kewajiban kepada pemasok atas pembelian kredit', 'active'],
            ['2102', 'Utang Beban', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Beban yang terjadi tetapi belum dibayar', 'active'],
            ['2103', 'Uang Muka Penjualan', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Uang muka pelanggan sebelum penjualan dipenuhi', 'active'],
            ['2104', 'Utang Lain-lain', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Kewajiban lain yang belum memiliki akun khusus', 'active'],
            ['2105', 'PPN Keluaran', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'PPN atas penjualan yang dicatat terpisah dari pendapatan; saldo mengikuti kewajiban pajak perusahaan', 'active'],
            ['3101', 'Modal Pemilik', 'Ekuitas', 'credit', 'Ekuitas', 'Setoran modal pemilik', 'active'],
            ['3102', 'Prive', 'Kontra Ekuitas', 'debit', 'Ekuitas', 'Pengambilan pribadi pemilik; perlu konfirmasi bentuk usaha', 'draft'],
            ['3103', 'Saldo Laba', 'Ekuitas', 'credit', 'Ekuitas', 'Akumulasi laba atau rugi periode sebelumnya', 'active'],
            ['4101', 'Penjualan', 'Pendapatan', 'credit', 'Pendapatan Usaha', 'Pendapatan dari penjualan barang', 'active'],
            ['4102', 'Retur Penjualan', 'Kontra Pendapatan', 'debit', 'Pendapatan Usaha', 'Pengurang penjualan karena barang dikembalikan pelanggan', 'active'],
            ['4103', 'Potongan Penjualan', 'Kontra Pendapatan', 'debit', 'Pendapatan Usaha', 'Jika kebijakan perusahaan menggunakan potongan penjualan', 'draft'],
            ['5101', 'Harga Pokok Penjualan', 'Beban', 'debit', 'Beban Pokok Penjualan', 'Biaya persediaan barang yang terjual; metode perpetual FIFO', 'active'],
            ['6101', 'Beban Gaji', 'Beban', 'debit', 'Beban Operasional', 'Beban gaji karyawan', 'active'],
            ['6102', 'Beban Sewa', 'Beban', 'debit', 'Beban Operasional', 'Beban sewa tempat atau fasilitas', 'active'],
            ['6103', 'Beban Listrik dan Air', 'Beban', 'debit', 'Beban Operasional', 'Beban utilitas', 'active'],
            ['6104', 'Beban Internet dan Telepon', 'Beban', 'debit', 'Beban Operasional', 'Beban komunikasi', 'active'],
            ['6105', 'Beban Transportasi', 'Beban', 'debit', 'Beban Operasional', 'Beban transportasi operasional', 'active'],
            ['6106', 'Beban Perlengkapan', 'Beban', 'debit', 'Beban Operasional', 'Pemakaian perlengkapan operasional', 'active'],
            ['6107', 'Beban Pemeliharaan dan Perbaikan', 'Beban', 'debit', 'Beban Operasional', 'Pemeliharaan aset atau fasilitas', 'active'],
            ['6108', 'Beban Penyusutan Peralatan', 'Beban', 'debit', 'Beban Operasional', 'Penyusutan peralatan; memerlukan data aset dan kebijakan penyusutan', 'active'],
            ['6109', 'Beban Penyusutan Kendaraan', 'Beban', 'debit', 'Beban Operasional', 'Penyusutan kendaraan; memerlukan data aset dan kebijakan penyusutan', 'active'],
            ['6110', 'Beban Administrasi dan Umum', 'Beban', 'debit', 'Beban Operasional', 'Beban administrasi umum', 'active'],
            ['7101', 'Pendapatan Lain-lain', 'Pendapatan', 'credit', 'Pendapatan di Luar Usaha', 'Pendapatan selain kegiatan utama jika ada', 'active'],
            ['7102', 'Beban Lain-lain', 'Beban', 'debit', 'Beban di Luar Usaha', 'Beban selain kegiatan utama jika ada', 'active'],
            ['8101', 'Beban Pajak Penghasilan', 'Beban', 'debit', 'Beban Pajak Penghasilan', 'Beban PPh Badan tahun berjalan', 'active'],
        ];
    }

    /**
     * Menambahkan akun bawaan yang belum ada di database (juga untuk database lama).
     * Tidak mengubah/menduplikasi akun yang sudah ada: dicek berdasarkan nama (tanpa beda huruf besar/kecil).
     * Jika kode bawaan sudah dipakai akun lain, dipakai kode kosong berikutnya.
     *
     * @return array<int, string> akun yang ditambahkan, format "kode nama"
     */
    public static function insertMissing(): array
    {
        $added = [];
        foreach (self::accounts() as [$code, $name, $category, $normalBalance, $group, $description, $status]) {
            if (DB::table('chart_of_accounts')->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }
            while (DB::table('chart_of_accounts')->where('code', $code)->exists()) {
                $code = (string) ((int) $code + 1);
            }
            DB::table('chart_of_accounts')->insert([
                'code' => $code, 'name' => $name, 'category' => $category, 'normal_balance' => $normalBalance,
                'account_group' => $group, 'usage_description' => $description, 'status' => $status,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $added[] = "{$code} {$name}";
        }

        return $added;
    }

    /**
     * Aman dijalankan ulang di database yang sudah berisi data:
     *   php artisan db:seed --class=VogileCoaSeeder
     * Hanya menambah akun bawaan yang belum ada; akun yang sudah ada tidak diubah.
     */
    public function run(): void
    {
        $added = self::insertMissing();
        $this->command?->info($added === [] ? 'Semua akun COA bawaan sudah ada.' : 'Akun COA ditambahkan: '.implode(', ', $added));
    }
}
