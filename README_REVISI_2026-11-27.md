# Catatan Revisi VOGILE — 27 November 2026

## Perubahan pada patch
- Penyesuaian lebar sidebar, logo di atas latar navy, topbar, ukuran tipografi, tabel, form, kartu ringkasan, dan responsivitas.
- Jurnal Umum ditampilkan dengan kolom Tanggal, Nama Akun, Referensi (kode akun/COA), Debet, dan Kredit.
- Retur penjualan dan pembelian memilih produk berdasarkan faktur yang dipilih. Kuantitas yang sudah masuk retur pending/verified dikurangi dari kuantitas yang dapat dipilih.
- Validasi server retur juga memeriksa ketersediaan kuantitas dari layer FIFO faktur asal.
- Harga jual pada form penjualan otomatis mengambil Master Barang dan tetap dapat diedit.
- Penjualan memiliki nomor dokumen/struk tersendiri (`receipt_number`) dan tampilan faktur yang dapat dicetak.
- Master Barang memiliki field satuan opsional untuk menampilkan U/M pada faktur.
- Diskon penjualan (nominal) dan diskon pembelian (nominal) tersedia.
- PPN 11% dihitung otomatis di sisi server atas DPP setelah diskon. Untuk pembelian, biaya angkut sementara dimasukkan ke dasar perhitungan PPN.

## Catatan penting akuntansi PPN
Database COA yang ada belum berisi akun khusus PPN Masukan dan PPN Keluaran. Oleh karena itu, patch ini menyimpan `tax_amount` dan memasukkan PPN ke total transaksi, tetapi jurnal penjualan/pembelian yang ada belum memisahkan PPN dari akun Penjualan/Persediaan. Hal ini ditampilkan sebagai peringatan di halaman Jurnal Umum. Jangan menggunakan jurnal/laporan keuangan sebagai pelaporan PPN final sebelum kode dan nama akun PPN yang disetujui perusahaan disediakan dan mekanisme posting PPN dilengkapi.

## Nomor struk
Nomor faktur dibuat otomatis oleh server, disimpan pada `sales.receipt_number`, dan ditampilkan pada daftar/verifikasi penjualan serta halaman faktur. Pola mengikuti contoh `26026374 - 21`; generator dimulai dari `26026375 - 21` (asumsi nomor pada contoh adalah nomor terakhir yang telah digunakan) dan berurutan dengan counter terkunci di `code_sequences`.

## Penerapan pada proyek lokal
1. Cadangkan folder proyek dan database.
2. Salin file-file patch ke folder `D:\xampp\htdocs\vogile_login_fix` dengan mempertahankan struktur folder.
3. Jangan mengganti atau menghapus `.env` lokal.
4. Jalankan `php artisan migrate` (jangan jalankan `migrate:fresh`).
5. Jalankan `php artisan test`.
6. Periksa form produk untuk mengisi satuan, lalu uji penjualan, pembelian, retur, dan cetak struk.

Patch ini tidak menyertakan `.env` atau `vendor`.


## Koreksi hasil uji paket 28 November 2026
- Menambahkan label bagian "Jurnal yang Tercatat" pada halaman Jurnal Umum tanpa mengganti judul laporan "Jurnal Umum".
- Melengkapi fixture tes retur pembelian dengan FIFO layer asal sebanyak 5 unit. Layanan retur memang memvalidasi kuantitas yang masih tersedia dari layer faktur asal, sehingga fixture harus menyediakan layer tersebut; aturan FIFO aplikasi tidak dilonggarkan.

## Koreksi nomor dokumen faktur (28 November 2026)
- Kolom nomor faktur dihapus dari form input penjualan.
- Nomor faktur dibuat otomatis saat transaksi disimpan dan dicatat pada `sales.receipt_number`.
- Nomor faktur ditampilkan di daftar penjualan/verifikasi dan di halaman faktur.
- Halaman faktur memakai susunan landscape, detail pelanggan/alamat, periode jatuh tempo, salesman, kolom diskon seperti contoh, total, ketentuan, dan area tanda tangan.
- Master Pelanggan memiliki alamat opsional untuk dicetak pada faktur.
- Untuk kredit, tanggal jatuh tempo wajib diisi; untuk tunai, tanggal jatuh tempo sama dengan tanggal transaksi.

## Nomor faktur otomatis (revisi 28 November 2026)
- Kolom nomor faktur dihapus dari form penjualan. Server membuat nomor setelah validasi dan menyimpannya di `sales.receipt_number`.
- Nomor faktur tampil di daftar penjualan/verifikasi dan pada halaman faktur yang bisa dicetak.
- Format mengikuti contoh `26026374 - 21`; konfigurasi awal ada di `config/vogile_receipt.php` atau `.env` (`VOGILE_RECEIPT_START`, `VOGILE_RECEIPT_SUFFIX`). Angka default dimulai `26026375 - 21`, dengan asumsi contoh merupakan nomor terakhir yang dipakai. Sesuaikan angka awal sebelum transaksi nyata bila perusahaan sudah menggunakan nomor lain.
- Detail faktur dibentuk dari tabel `sales` dan `sale_details`; file PDF tidak disimpan sebagai data transaksi.
- Master Pelanggan memiliki alamat opsional untuk dicantumkan pada faktur. Penjualan kredit meminta tanggal jatuh tempo; penjualan tunai menggunakan tanggal transaksi sebagai jatuh tempo.
- Faktur mengikuti tata letak contoh: identitas perusahaan, penerima/alamat, nomor faktur, tanggal/jatuh tempo/salesman, tabel detail dan diskon, total, ketentuan pembayaran, dan area tanda tangan. Diskon transaksi dialokasikan proporsional ke kolom Disc Promo per item agar total baris cocok dengan nilai DPP.
