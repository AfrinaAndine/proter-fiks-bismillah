# Revisi Pembayaran Utang, Beban Operasional, dan Jurnal VOGILE

## 1. Pembayaran Utang

- Pengajuan/input dan pemeriksaan/verifikasi pembayaran utang dilakukan oleh **Kepala Admin**.
- **Owner tidak memiliki akses** ke menu, halaman input, detail, atau tindakan pembayaran utang.
- Form menyediakan faktur pembelian kredit, tanggal pembayaran, sumber dana, dan nominal.
- Sumber dana dipilih eksplisit: **Kas** atau **Bank**.
- Pengajuan membuat status `pending`; jurnal dibuat ketika Kepala Admin menyetujui.
- Mapping aktif:
  - Kas: Debit 2101 Utang Usaha, Kredit 1101 Kas.
  - Bank: Debit 2101 Utang Usaha, Kredit 1102 Bank.

## 2. Nama Menu Verifikasi

Untuk role yang hanya memeriksa, nama menu dan judul halaman diawali kata **Verifikasi**, misalnya Verifikasi Pembelian, Verifikasi Retur Pembelian, Verifikasi Pembayaran Utang, Verifikasi Penjualan, dan Verifikasi Pembayaran Piutang. Pengguna penginput tetap melihat nama transaksi biasa.

## 3. Beban Operasional

Form Kasir hanya meminta empat input:
1. Jenis Beban
2. Tanggal
3. Total Beban
4. Keterangan

Kode dan nama akun COA ditentukan oleh sistem dari jenis beban yang dipilih. Form tidak meminta pengguna mengisi kode akun.

Konfigurasi jurnal pada alur beban Kasir:
- Debit akun beban terpilih (6101–6107 atau 6110).
- Kredit 1101 Kas.

Akun penyusutan 6108 dan 6109 tidak ditawarkan sebagai beban kasir karena pencatatan penyusutan memerlukan data aset dan mapping khusus (6108/1202 atau 6109/1204). Akun penyusutan tidak dimasukkan ke daftar jenis beban Kasir sampai alur penyusutan disediakan.

**Asumsi yang terlihat:** form beban tidak memiliki pilihan media pembayaran. Karena itu mapping aktif mengkredit Kas (1101). Jika perusahaan membayar melalui Bank atau mengakui utang beban, form dan alur pembayaran harus diperluas sebelum mapping tersebut diaktifkan.

## 4. Konfigurasi Jurnal Umum di Kode Program

Jurnal dibentuk otomatis sebagai pasangan debit-kredit berdasarkan konfigurasi kode program pada `config/vogile_journal.php` dengan system key internal COA. Tidak ada tabel mapping akun di database; tabel `chart_of_accounts` tetap menjadi master akun. Jurnal hanya dibentuk pada saat transaksi mencapai status yang ditentukan oleh alur bisnis (misalnya setelah diverifikasi untuk pembelian, penjualan, dan pembayaran utang/piutang). Beban operasional dicatat beserta jurnal pada saat disimpan.

Mapping inti yang aktif mengikuti lembar `Mapping Jurnal` pada `Draft_COA_VOGILE.xlsx` dan implementasi perpetual FIFO:

| Transaksi | Debit | Kredit |
|---|---|---|
| Pembelian tunai | 1104 Persediaan | 1101 Kas |
| Pembelian kredit | 1104 Persediaan | 2101 Utang Usaha |
| Pembayaran utang via Kas | 2101 Utang Usaha | 1101 Kas |
| Pembayaran utang via Bank | 2101 Utang Usaha | 1102 Bank |
| Retur pembelian kredit | 2101 Utang Usaha | 1104 Persediaan |
| Retur pembelian tunai/refund | 1101 Kas | 1104 Persediaan |
| Penjualan tunai | 1101 Kas | 4101 Penjualan |
| Penjualan kredit | 1103 Piutang Usaha | 4101 Penjualan |
| HPP penjualan | 5101 HPP | 1104 Persediaan |
| Pembayaran piutang | 1101 Kas | 1103 Piutang Usaha |
| Retur penjualan kredit | 4102 Retur Penjualan | 1103 Piutang Usaha |
| Retur penjualan tunai/refund | 4102 Retur Penjualan | 1101 Kas |
| Pembalikan HPP retur yang kembali layak jual | 1104 Persediaan | 5101 HPP |
| Beban operasional | akun beban terpilih | 1101 Kas |

Aturan jurnal yang membutuhkan fitur atau kebijakan yang belum tersedia (misalnya pembayaran pembelian/penjualan lain melalui Bank, utang beban, pembelian aset tetap, penyusutan, prepaid, uang muka, pendapatan/beban lain-lain, prive, dan potongan penjualan) tetap `draft` atau memerlukan konfirmasi. Tidak dipakai otomatis.

## 5. COA dan SQL MySQL

Daftar 33 akun pada sheet `Master COA` disediakan dalam file `VOGILE_COA_MySQL.sql` dan `database/seeders/VOGILE_COA_MySQL.sql`.

- Script hanya mengisi Master COA menggunakan `INSERT IGNORE`; akun yang sudah ada tidak ditimpa.
- Script tidak membuat tabel dan tidak mengisi data mapping jurnal.
- Seluruh aturan pasangan debit-kredit disimpan di `config/vogile_journal.php` dengan system key internal COA.
- Akun 3102 Prive dan 4103 Potongan Penjualan tetap berstatus draft mengikuti workbook.
- Jalankan setelah seluruh migration VOGILE selesai pada database MySQL `vogile` yang benar.

Alternatif menggunakan Laravel seeder:

```powershell
php artisan db:seed --class=VogileAccessSeeder
php artisan db:seed --class=VogileCoaSeeder
```

## 6. Perubahan skema

Migration `2026_11_23_000200_add_payment_method_to_payable_payments.php` menambahkan `payment_method` pada pembayaran utang. Migration `2026_11_23_000300_drop_transaction_account_mappings.php` menghapus tabel mapping lama. Konfigurasi jurnal merujuk nama akun pada tabel COA; kode akun terbaru diambil langsung dari tabel tersebut. Kolom `system_key` tidak digunakan dan dibersihkan melalui migration `2026_11_23_000500_remove_system_key_from_chart_of_accounts.php`. Data pembayaran lama diberi default `cash` agar tetap kompatibel.

## 7. Instalasi revisi

```powershell
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=VogileAccessSeeder
php artisan db:seed --class=VogileCoaSeeder
php artisan test
```

Jangan gunakan `migrate:fresh`. Pastikan backup database tersedia sebelum perubahan skema.
