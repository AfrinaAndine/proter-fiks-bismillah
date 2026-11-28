# Panduan Pembelian Langsung dan FIFO VOGILE

## Perubahan alur pembelian

VOGILE tidak memakai Purchase Order. Admin Pembelian mencatat pembelian langsung dengan memilih supplier, tanggal, jenis pembelian (tunai/kredit), dan detail barang. Kepala Admin memverifikasi pembelian. Stok belum bertambah sebelum transaksi disetujui.

## Kartu stok FIFO per barang

- Kartu stok dipilih berdasarkan satu kode barang.
- Setiap pembelian terverifikasi membentuk layer biaya untuk barang terkait.
- Biaya per unit layer berasal dari subtotal barang, ditambah alokasi biaya angkut dan dikurangi alokasi diskon secara proporsional.
- Penjualan terverifikasi menggunakan layer terlama terlebih dahulu berdasarkan tanggal penerimaan; jika tanggal sama, urutan ID layer digunakan.
- HPP dihitung dari biaya layer yang benar-benar dikonsumsi.
- Retur pembelian mengurangi sisa layer faktur asal. Retur penjualan memulihkan kuantitas ke layer asal pada detail penjualan.

## Migrasi database

1. Buat backup database MySQL terlebih dahulu.
2. Pertahankan file `.env` lokal.
3. Jalankan `php artisan migrate` untuk menambahkan kategori barang, data layer FIFO, pencatatan konsumsi FIFO, serta menghapus tabel/relasi Purchase Order lama bila masih ada.
4. Jangan jalankan `php artisan migrate:fresh` pada database yang berisi data.
5. Setelah migrasi, jalankan `php artisan optimize:clear`.

Jika stok pada Master Data Barang sudah berisi saldo dari penggunaan sebelum FIFO, tetapi belum memiliki layer FIFO, sistem akan menolak persetujuan penjualan yang layer-nya tidak mencukupi. Saldo awal perlu direkonsiliasi dengan jumlah dan biaya perolehan yang benar terlebih dahulu. Jangan membuat biaya awal berdasarkan perkiraan.

## Pengujian yang disediakan

```powershell
php artisan test --filter=VogileFifoInventoryTest
php artisan test --filter=VogileMasterTransactionAccessRulesTest
php artisan test --filter=VogileTransactionRulesTest
```
