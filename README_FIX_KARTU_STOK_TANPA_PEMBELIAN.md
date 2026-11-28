# Perbaikan Kartu Stok FIFO Tanpa Pembelian

## Perilaku setelah patch

- Kartu stok dapat dibuka untuk setiap barang yang sudah tercatat di Master Data Barang, walaupun barang belum pernah dibeli dan belum memiliki saldo awal.
- Bila belum ada mutasi, tabel kartu stok tetap ditampilkan dengan baris informatif `Saldo Awal (Belum Ada Mutasi)` dan saldo kuantitas/nilai sebesar 0,00.
- Baris informatif tersebut hanya dibuat dalam hasil query untuk tampilan. Baris ini bukan transaksi, tidak membuat layer FIFO, dan tidak menulis perubahan ke database.
- Rincian layer FIFO menampilkan keterangan bahwa layer belum tersedia sampai terdapat saldo awal atau barang masuk.
- Apabila belum ada Master Barang sama sekali, halaman memberi arahan untuk menambah Master Barang terlebih dahulu.

## File yang berubah

1. `app/Http/Controllers/ReportController.php`
2. `resources/views/reports/stock-card.blade.php`
3. `tests/Feature/VogileReportsQueryOnlyTest.php`

## Pemasangan

Ekstrak isi ZIP patch ke direktori utama proyek Laravel dan izinkan tiga file di atas diganti. Jalankan:

```powershell
php artisan optimize:clear
php artisan test --filter=VogileReportsQueryOnlyTest
php artisan test --filter=VogileOpeningStockTest
php artisan test
```

Patch ini tidak menambahkan migration maupun tabel. Jangan jalankan `migrate:fresh`.
