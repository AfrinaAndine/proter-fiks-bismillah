<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VogileAccountMappingSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['1101', 'Kas', 'Aset', 'debit', 'Aset Lancar', 'Penerimaan dan pengeluaran kas tunai', 'active'],
            ['1102', 'Bank', 'Aset', 'debit', 'Aset Lancar', 'Penerimaan dan pengeluaran melalui rekening bank', 'active'],
            ['1103', 'Piutang Usaha', 'Aset', 'debit', 'Aset Lancar', 'Tagihan kepada pelanggan atas penjualan kredit', 'active'],
            ['1104', 'Persediaan Barang Dagang', 'Aset', 'debit', 'Aset Lancar', 'Persediaan barang untuk dijual; asumsi pencatatan perpetual dan FIFO', 'active'],
            ['1105', 'Uang Muka Pembelian', 'Aset', 'debit', 'Aset Lancar', 'Pembayaran di muka kepada pemasok jika digunakan', 'active'],
            ['1106', 'Beban Dibayar di Muka', 'Aset', 'debit', 'Aset Lancar', 'Pembayaran beban untuk periode mendatang', 'active'],
            ['1201', 'Peralatan', 'Aset', 'debit', 'Aset Tidak Lancar', 'Peralatan milik perusahaan jika ada', 'active'],
            ['1202', 'Akumulasi Penyusutan Peralatan', 'Kontra Aset', 'credit', 'Aset Tidak Lancar', 'Akumulasi penyusutan peralatan', 'active'],
            ['1203', 'Kendaraan', 'Aset', 'debit', 'Aset Tidak Lancar', 'Kendaraan milik perusahaan jika ada', 'active'],
            ['1204', 'Akumulasi Penyusutan Kendaraan', 'Kontra Aset', 'credit', 'Aset Tidak Lancar', 'Akumulasi penyusutan kendaraan', 'active'],
            ['2101', 'Utang Usaha', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Kewajiban kepada pemasok atas pembelian kredit', 'active'],
            ['2102', 'Utang Beban', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Beban yang terjadi tetapi belum dibayar', 'active'],
            ['2103', 'Uang Muka Penjualan', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Uang muka pelanggan sebelum penjualan dipenuhi', 'active'],
            ['2104', 'Utang Lain-lain', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek', 'Kewajiban lain yang belum memiliki akun khusus', 'active'],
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
        ];

        foreach ($accounts as [$code, $name, $category, $normalBalance, $group, $description, $status]) {
            if (! DB::table('chart_of_accounts')->where('code', $code)->exists()) {
                DB::table('chart_of_accounts')->insert([
                    'code' => $code, 'name' => $name, 'category' => $category,
                    'normal_balance' => $normalBalance, 'account_group' => $group,
                    'usage_description' => $description, 'status' => $status,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $mappings = [
            ['purchase', 'cash', '1104', '1101', 'active', 'Pembelian tunai: Debit Persediaan, Kredit Kas.'],
            ['purchase', 'credit', '1104', '2101', 'active', 'Pembelian kredit: Debit Persediaan, Kredit Utang Usaha.'],
            ['purchase', 'bank', '1104', '1102', 'draft', 'Belum tersedia pilihan rekening bank pada form pembelian.'],
            ['payable_payment', 'cash', '2101', '1101', 'active', 'Pembayaran utang oleh Kepala Admin melalui Kas: Debit Utang Usaha, Kredit Kas.'],
            ['payable_payment', 'bank', '2101', '1102', 'active', 'Pembayaran utang oleh Kepala Admin melalui Bank: Debit Utang Usaha, Kredit Bank.'],
            ['payable_payment', 'default', '2101', '1101', 'draft', 'Mapping lama; pembayaran utang baru memilih Kas atau Bank secara eksplisit.'],
            ['purchase_return', 'cash', '1101', '1104', 'active', 'Retur pembelian tunai: Debit Kas, Kredit Persediaan; memerlukan pengembalian dana tunai.'],
            ['purchase_return', 'credit', '2101', '1104', 'active', 'Retur pembelian kredit: Debit Utang Usaha, Kredit Persediaan.'],
            ['sale', 'cash', '1101', '4101', 'active', 'Penjualan tunai: Debit Kas, Kredit Penjualan.'],
            ['sale', 'credit', '1103', '4101', 'active', 'Penjualan kredit: Debit Piutang Usaha, Kredit Penjualan.'],
            ['sale_hpp', 'fifo', '5101', '1104', 'active', 'Pengakuan HPP berdasarkan biaya layer FIFO yang dipakai.'],
            ['receivable_payment', 'default', '1101', '1103', 'active', 'Penerimaan pembayaran piutang; diasumsikan masuk Kas karena form belum meminta media penerimaan.'],
            ['sale_return', 'cash', '4102', '1101', 'active', 'Retur penjualan tunai: Debit Retur Penjualan, Kredit Kas.'],
            ['sale_return', 'credit', '4102', '1103', 'active', 'Retur penjualan kredit: Debit Retur Penjualan, Kredit Piutang Usaha.'],
            ['sale_return_hpp', 'fifo', '1104', '5101', 'active', 'Pembalikan HPP berdasarkan biaya layer FIFO asal yang dikembalikan ke stok.'],
            ['operational_expense', '6101', '6101', '1101', 'active', 'Beban Gaji; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6102', '6102', '1101', 'active', 'Beban Sewa; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6103', '6103', '1101', 'active', 'Beban Listrik dan Air; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6104', '6104', '1101', 'active', 'Beban Internet dan Telepon; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6105', '6105', '1101', 'active', 'Beban Transportasi; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6106', '6106', '1101', 'active', 'Beban Perlengkapan; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6107', '6107', '1101', 'active', 'Beban Pemeliharaan dan Perbaikan; Kredit Kas sesuai alur input Kasir.'],
            ['operational_expense', '6110', '6110', '1101', 'active', 'Beban Administrasi dan Umum; Kredit Kas sesuai alur input Kasir.'],
            ['receivable_payment', 'bank', '1102', '1103', 'draft', 'Penerimaan piutang melalui Bank belum diminta pada form.'],
            ['sale', 'bank', '1102', '4101', 'draft', 'Penjualan melalui Bank belum memiliki opsi media pembayaran pada form.'],
            ['purchase_return', 'supplier_credit', '2101', '1104', 'draft', 'Retur pembelian yang menjadi kredit pemasok perlu alur settlement terpisah.'],
            ['operational_expense', '6108', '6108', '1101', 'draft', 'Beban Penyusutan Peralatan bukan pembayaran kas; pencatatan penyusutan menggunakan mapping depresiasi tersendiri.'],
            ['operational_expense', '6109', '6109', '1101', 'draft', 'Beban Penyusutan Kendaraan bukan pembayaran kas; pencatatan penyusutan menggunakan mapping depresiasi tersendiri.'],
            ['operational_expense', 'bank:6101', '6101', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6102', '6102', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6103', '6103', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6104', '6104', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6105', '6105', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6106', '6106', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6107', '6107', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'bank:6108', '6108', '1102', 'draft', 'Penyusutan peralatan tidak diproses sebagai pembayaran kas/bank.'],
            ['operational_expense', 'bank:6109', '6109', '1102', 'draft', 'Penyusutan kendaraan tidak diproses sebagai pembayaran kas/bank.'],
            ['operational_expense', 'bank:6110', '6110', '1102', 'draft', 'Template beban operasional melalui Bank; belum tersedia pilihan media pembayaran pada form.'],
            ['operational_expense', 'unpaid:6101', '6101', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6102', '6102', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6103', '6103', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6104', '6104', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6105', '6105', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6106', '6106', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6107', '6107', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['operational_expense', 'unpaid:6108', '6108', '2102', 'draft', 'Penyusutan tidak membentuk utang beban kasir.'],
            ['operational_expense', 'unpaid:6109', '6109', '2102', 'draft', 'Penyusutan tidak membentuk utang beban kasir.'],
            ['operational_expense', 'unpaid:6110', '6110', '2102', 'draft', 'Template beban operasional belum dibayar; belum tersedia status utang beban pada form.'],
            ['accrued_expense_payment', 'default', '2102', '1101', 'draft', 'Pembayaran utang beban; memerlukan transaksi terpisah untuk pelunasan.'],
            ['owner_capital_contribution', 'default', '1101', '3101', 'draft', 'Setoran modal pemilik; belum ada form transaksi setoran modal.'],
            ['fixed_asset_purchase', 'cash', '1201', '1101', 'draft', 'Pembelian aset tetap tunai; memerlukan data dan kebijakan kapitalisasi aset.'],
            ['fixed_asset_purchase', 'credit', '1201', '2101', 'draft', 'Pembelian aset tetap kredit; memerlukan data dan kebijakan kapitalisasi aset.'],
            ['depreciation', 'equipment', '6108', '1202', 'draft', 'Penyusutan peralatan; memerlukan register aset, nilai residu, masa manfaat, dan kebijakan.'],
            ['depreciation', 'vehicle', '6109', '1204', 'draft', 'Penyusutan kendaraan; memerlukan register aset, nilai residu, masa manfaat, dan kebijakan.'],
            ['prepaid_expense', 'default', '1106', '1101', 'draft', 'Beban dibayar di muka; memerlukan rincian manfaat dan periode alokasi.'],
            ['purchase_advance', 'default', '1105', '1101', 'draft', 'Uang muka pembelian; memerlukan alur uang muka pemasok.'],
            ['sales_advance', 'default', '1101', '2103', 'draft', 'Uang muka penjualan; memerlukan alur uang muka pelanggan.'],
            ['other_income', 'default', '1101', '7101', 'draft', 'Pendapatan lain-lain; jenis transaksi belum tersedia pada aplikasi.'],
            ['other_expense', 'default', '7102', '1101', 'draft', 'Beban lain-lain; jenis transaksi belum tersedia pada aplikasi.'],
        ];

        foreach ($mappings as [$type, $condition, $debit, $credit, $status, $notes]) {
            $existing = DB::table('transaction_account_mappings')
                ->where('transaction_type', $type)
                ->where('condition_key', $condition)
                ->orderBy('id')
                ->first();

            $payload = [
                'debit_account_code' => $debit,
                'credit_account_code' => $credit,
                'required_inputs' => json_encode(['amount']),
                'status' => $status,
                'notes' => $notes,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('transaction_account_mappings')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('transaction_account_mappings')->insert([
                    'transaction_type' => $type,
                    'condition_key' => $condition,
                    ...$payload,
                    'created_at' => now(),
                ]);
            }
        }
    }
}
