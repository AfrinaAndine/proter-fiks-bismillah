# Perbaikan Pengujian FIFO dan Perlindungan Saldo Stok

## Perubahan

1. Mutasi stok dari transaksi FIFO kini dilakukan melalui query builder di `FifoInventoryService`, bukan `Product::increment()` / `Product::decrement()`.
2. Event `Product::updating` tetap melindungi `stock_quantity`, saldo awal, tanggal saldo awal, dan biaya saldo awal agar tidak dapat diedit melalui Master Data Barang.
3. Mutasi masuk/keluar hanya dilakukan oleh service FIFO yang dipanggil dari proses verifikasi transaksi.
4. Pengujian tanggal layer saldo awal menggunakan `whereDate()` sehingga kompatibel dengan representasi DATE/DATETIME SQLite dan MySQL.
5. Username pemeriksa penjualan pada test saldo awal dibuat unik agar tidak bentrok dengan username pemeriksa pembelian.

## Perintah pengujian

```powershell
php artisan test --filter=VogileOpeningStockTest
php artisan test --filter=VogileFifoInventoryTest
```

Tidak ada migration baru dan tidak perlu menjalankan `migrate:fresh`.
