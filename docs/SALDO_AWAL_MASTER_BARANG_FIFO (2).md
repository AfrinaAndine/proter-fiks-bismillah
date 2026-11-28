# Saldo Awal Persediaan pada Master Data Barang

## Kebijakan

- Saldo awal diisi saat membuat Master Data Barang.
- Setelah barang tersimpan, saldo awal dan saldo stok saat ini bersifat read-only di Master Data Barang.
- Stok berubah hanya melalui transaksi yang disetujui (pembelian, penjualan, retur pembelian, dan retur penjualan).
- Saldo awal bukan transaksi pembelian dan tidak membuat Purchase maupun jurnal otomatis.
- Untuk FIFO, stok awal dengan kuantitas di atas nol wajib mempunyai tanggal saldo awal dan harga perolehan awal per unit yang diketahui.

## Data yang dicatat saat Create Barang

- `opening_stock_quantity`: kuantitas saldo awal yang diinput saat barang dibuat.
- `opening_stock_date`: tanggal saldo awal.
- `opening_unit_cost`: harga perolehan per unit sebagai dasar nilai persediaan FIFO.
- `stock_quantity`: saldo berjalan, diinisialisasi sama dengan saldo awal, lalu berubah hanya melalui transaksi.

## Layer FIFO pembuka

Jika kuantitas saldo awal lebih dari nol, sistem membuat satu `inventory_layers` dengan `source_type = opening`, `purchase_invoice_number = NULL`, tanggal, kuantitas, dan biaya perolehan yang diinput. Layer ini menjadi lapisan tertua sesuai tanggal saldo awal dan akan dikonsumsi sebelum layer pembelian yang lebih baru.

`inventory_layers` adalah catatan operasional persediaan/FIFO, bukan tabel laporan. Stock Card tetap dihitung secara query dari saldo awal, pembelian terverifikasi, penjualan terverifikasi, dan retur terverifikasi.

## Perubahan setelah Create

Form Edit Barang menampilkan saldo awal, tanggal, biaya awal, dan saldo stok berjalan sebagai read-only. Request update tidak menerima data saldo. Model juga menolak perubahan langsung terhadap saldo melalui Eloquent `save/update`. Perubahan kuantitas oleh service transaksi dilakukan melalui operasi increment/decrement di dalam transaksi database.

## Data lama

Migrasi tidak menebak harga perolehan untuk produk lama yang sudah memiliki `stock_quantity` tetapi belum memiliki layer FIFO. Saldo lama seperti itu perlu direkonsiliasi berdasarkan dokumen sumber sebelum dapat dipakai pada persetujuan penjualan FIFO.
