# VOGILE — Full Source Code (Revisi UI/UX & Transaksi)

Paket ini adalah proyek Laravel lengkap yang digabungkan dengan revisi VOGILE sampai 28 November 2026.

## Isi paket
- Seluruh source aplikasi Laravel, routes, migrations, seeders, tests, views, assets, dan konfigurasi.
- Revisi UI/UX sidebar, topbar, tipografi, tabel, form, dan responsive layout.
- Format halaman Jurnal Umum dengan Referensi berisi kode akun/COA.
- Pemilihan barang retur berdasarkan faktur asal dengan validasi kuantitas.
- Harga jual otomatis dari Master Barang dan tetap dapat diedit.
- Nomor faktur otomatis (`receipt_number`), ditampilkan pada daftar/verifikasi penjualan, dan halaman faktur cetak dengan tata letak mengikuti contoh faktur perusahaan.
- Field satuan pada Master Barang.
- Diskon nominal dan perhitungan PPN 11% yang dicatat pada transaksi.
- Migration tambahan tanggal 27 dan 28 November 2026, termasuk alamat pelanggan pada faktur.

## Yang sengaja tidak disertakan
- `.env` lokal (berisi konfigurasi/rahasia komputer pengguna). Buat dari `.env.example`.
- `vendor/` (dependensi Composer). Pasang ulang dengan `composer install`.
- `.git/`, cache, log, dan file runtime.

## Instalasi pada Windows/XAMPP
1. Ekstrak folder `vogile_login_fix` ke `D:\xampp\htdocs\`.
2. Buka terminal pada folder proyek.
3. Jalankan `composer install`.
4. Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi database lokal.
5. Jalankan `php artisan key:generate` hanya untuk instalasi baru. Untuk proyek yang sudah memiliki APP_KEY, pertahankan key tersebut.
6. Buat database MySQL bernama `vogile` sesuai `.env`.
7. Jalankan `php artisan migrate` (jangan gunakan `migrate:fresh` pada database yang berisi data).
8. Jalankan `php artisan optimize:clear`.
9. Jalankan tes dengan `php artisan test`.
10. Jalankan `php artisan serve` atau gunakan konfigurasi Apache XAMPP.

## Catatan penting
- Jangan menimpa `.env` proyek lokal yang sudah digunakan.
- Selalu backup folder proyek dan database sebelum menerapkan revisi.
- PPN 11% dihitung dan disimpan pada transaksi. COA sumber belum memuat akun PPN Masukan/Keluaran; karena itu jurnal yang ada belum memisahkan akun PPN. Jangan gunakan hasil jurnal/laporan ini sebagai pelaporan PPN final sampai akun COA dan kebijakan posting PPN disetujui.
- Nomor faktur tidak lagi diinput pada form. Server membuat dan menyimpan nomor otomatis menggunakan pola `26026375 - 21`, berlanjut berurutan. Nilai awal dapat disesuaikan melalui `VOGILE_RECEIPT_START` dan `VOGILE_RECEIPT_SUFFIX` di `.env`. Nilai default mengasumsikan contoh faktur `26026374 - 21` merupakan nomor terakhir yang telah digunakan.
- Beberapa file salinan bernama `(2)` yang isinya berbeda dari file utama dipindahkan ke `_legacy_duplicate_versions/` di luar jalur aplikasi. File tersebut hanya arsip pemeriksaan dan tidak dimuat Laravel. Salinan yang byte-identik tidak disertakan.

## Status verifikasi paket
Struktur dan integritas arsip diperiksa setelah penggabungan revisi. Jalankan `php artisan test` di komputer pengembangan untuk mengonfirmasi hasil pada lingkungan PHP, ekstensi, dan database lokal.

## Koreksi tes (28 November 2026)
- Halaman Jurnal Umum menampilkan label bagian "Jurnal yang Tercatat" dan tetap mempertahankan judul laporan "Jurnal Umum".
- Fixture pengujian retur pembelian sekarang menyediakan FIFO layer asal sesuai kuantitas pembelian. Aturan FIFO pada aplikasi tidak diubah.

## Koreksi nomor dokumen faktur (28 November 2026)
- Kolom nomor faktur dihapus dari form input penjualan.
- Nomor faktur dibuat otomatis saat transaksi disimpan dan dicatat pada `sales.receipt_number`.
- Nomor faktur ditampilkan di daftar penjualan/verifikasi dan di halaman faktur.
- Halaman faktur memakai susunan landscape, detail pelanggan/alamat, periode jatuh tempo, salesman, kolom diskon seperti contoh, total, ketentuan, dan area tanda tangan.
- Master Pelanggan memiliki alamat opsional untuk dicetak pada faktur.
- Untuk kredit, tanggal jatuh tempo wajib diisi; untuk tunai, tanggal jatuh tempo sama dengan tanggal transaksi.

Konfigurasi nomor faktur otomatis: `config/vogile_receipt.php` (`VOGILE_RECEIPT_START`, `VOGILE_RECEIPT_SUFFIX` pada `.env`). Nilai awal default `26026375 - 21` mengasumsikan contoh yang dikirim adalah nomor terakhir yang sudah digunakan.


## Revisi alur retur dan PPN (28 November 2026)

Lihat `docs/REVISI_ALUR_RETUR_PPN_DAN_JURNAL_2026-11-28.md` untuk perubahan alur: retur penjualan dan beban operasional langsung masuk jurnal tanpa verifikasi; retur pembelian tetap diverifikasi; retur pembelian dan penjualan menyimpan DPP serta PPN proporsional dari faktur asal. Jalankan `php artisan migrate` setelah memasang source ini.
