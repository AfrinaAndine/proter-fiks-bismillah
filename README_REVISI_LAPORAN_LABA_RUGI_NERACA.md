# Revisi Laporan Laba Rugi dan Neraca (5 Desember 2026)

## Yang berubah
- **Laporan Laba Rugi** (`resources/views/reports/income-statement.blade.php`)
  - Format dua kolom: Rincian dan Jumlah.
  - Retur Penjualan dan Potongan Penjualan tampil per akun sebagai pengurang.
  - Ada subtotal: Penjualan Bersih, Total HPP, Laba Bruto, Total Beban Operasional, Laba Operasi, Total di Luar Usaha, Laba Sebelum Pajak (dan Laba Setelah Pajak jika jurnal pajak ada).
  - Tombol **Cetak / Simpan PDF**.
- **Laporan Neraca** (`resources/views/reports/balance-sheet.blade.php`)
  - Format laporan posisi keuangan standar (bukan kolom debit/kredit).
  - Subtotal per kelompok: Aset Lancar, Aset Tidak Lancar, Liabilitas Jangka Pendek, dst.
  - Akumulasi penyusutan tampil di kelompok Aset Tidak Lancar sebagai pengurang (dalam kurung); prive sebagai pengurang ekuitas.
  - Perbaikan: saldo aset negatif sebelumnya tampil "—" padahal ikut dijumlah; sekarang tampil dalam kurung.
  - Tombol **Cetak / Simpan PDF**.
- **CSS** (`public/css/vogile.css`): gaya baris subtotal dan tampilan cetak A4 (menu, filter, dan tombol disembunyikan saat dicetak).
- **Tes** (`tests/Feature/VogileFinancialReportsTest.php`): tes baru untuk subtotal, akun kontra, dan tombol cetak.

Perhitungan di `ReportController` tidak diubah. Tidak ada migration baru.

## Cara pasang
1. Backup folder proyek.
2. Salin keempat file di atas ke folder proyek (timpa file lama), dengan path yang sama.
3. Jalankan `php artisan optimize:clear`.
4. Jalankan `php artisan test --filter=VogileFinancialReportsTest` (harus 8 passed).

## Cara membuka
Login sebagai **Owner** (hanya role ini yang punya izin `reports.financial.view`), lalu buka menu
Laporan → **Laporan Laba Rugi** atau **Laporan Neraca**, atau langsung:
- `/reports/income-statement?from=2026-01-01&to=2026-12-31`
- `/reports/balance-sheet?as_of=2026-12-31`

Laporan dihitung dari tabel `journal_entries`, jadi angka baru muncul setelah ada transaksi yang terverifikasi dan terjurnal.
Jika role lain juga perlu melihat laporan, tambahkan `reports.financial.view` ke role itu di `database/seeders/VogileAccessSeeder.php`, lalu jalankan `php artisan db:seed --class=VogileAccessSeeder`.
