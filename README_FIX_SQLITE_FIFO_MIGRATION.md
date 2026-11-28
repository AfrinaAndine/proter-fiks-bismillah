# Perbaikan Migration FIFO untuk SQLite dan MySQL

## Penyebab sebenarnya
Pengujian SQLite gagal saat migration `2026_11_22_001200_add_opening_stock_fifo_to_product_master.php` menjalankan `change()` pada kolom `inventory_layers.purchase_invoice_number` yang memiliki foreign key. Proses perubahan kolom memicu operasi pelepasan foreign key berdasarkan nama, yang tidak didukung oleh SQLite grammar.

## Perubahan
- Migration awal `000600` sekarang membuat `purchase_invoice_number` nullable sejak awal, sehingga layer saldo awal dapat dibuat tanpa nomor faktur.
- Migration `001200` tetap mengubah kolom tersebut menjadi nullable pada instalasi MySQL lama, tetapi melewati `change()` pada SQLite.
- Rollback hanya mengubah kembali nullability pada driver non-SQLite setelah pemeriksaan layer saldo awal.
- Migration penghapusan Purchase Order menggunakan daftar kolom saat melepas foreign key, bukan nama constraint.
- Tidak ada tabel laporan atau Stock Card yang ditambahkan.

## Dampak pada database lokal
MySQL lokal yang sudah berhasil menjalankan migration `001200` tidak perlu menjalankan migration yang sama ulang; Laravel akan melihatnya sudah tercatat selesai. Perubahan `000600` berlaku untuk instalasi baru dan database pengujian SQLite yang menjalankan migration dari awal.

Jalankan `php artisan migrate` seperti biasa. Untuk pengujian, gunakan `php artisan test --filter=VogileOpeningStockTest` dan `php artisan test --filter=VogileFifoInventoryTest`. Jangan menjalankan `migrate:fresh` pada database perusahaan atau database kerja yang berisi data.
