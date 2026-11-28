# Pembelian Langsung dan Kartu Stok FIFO

## Pembelian

VOGILE tidak menggunakan Purchase Order. Admin Pembelian membuat transaksi pembelian langsung dengan memilih supplier, tanggal, jenis pembelian, barang, kuantitas, harga satuan, biaya angkut, dan diskon bila ada. Transaksi menunggu verifikasi Kepala Admin.

## FIFO per barang

1. Pembelian yang disetujui membentuk layer persediaan untuk masing-masing barang.
2. Nilai biaya layer berasal dari subtotal barang ditambah alokasi biaya angkut dan dikurangi alokasi diskon pembelian secara proporsional.
3. Penjualan yang disetujui mengambil kuantitas dari layer yang paling lama diterima (tanggal penerimaan paling awal; ID layer sebagai pemecah jika tanggal sama).
4. HPP penjualan dicatat dari jumlah biaya layer yang dikonsumsi.
5. Retur pembelian hanya mengurangi sisa kuantitas layer dari faktur pembelian asal.
6. Retur penjualan mengembalikan kuantitas ke layer asal yang pernah dikonsumsi pada penjualan tersebut.
7. Kartu stok ditampilkan per barang, memuat kuantitas dan nilai masuk/keluar, saldo, serta rincian layer FIFO yang masih tersisa.

## Catatan saldo lama

Stok lama yang belum memiliki layer FIFO tidak boleh diberi biaya secara otomatis tanpa data pendukung. Kuantitas dan biaya saldo awal harus direkonsiliasi terlebih dahulu. Sistem menolak persetujuan penjualan jika jumlah layer FIFO yang tersedia tidak mencukupi.


## Laporan dan Stock Card bersifat query-only

Seluruh laporan VOGILE dibentuk saat halaman dibuka melalui query terhadap data sumber. Hasil laporan tidak disimpan ke tabel khusus laporan, tidak dibuat snapshot laporan, dan tidak memerlukan tabel `reports`, `purchase_reports`, `sales_reports`, atau `stock_cards`.

Sumber data laporan antara lain:
- Laporan pembelian: `purchases` dan relasi detail pembelian yang berstatus terverifikasi.
- Laporan penjualan: `sales` dan detail penjualan yang berstatus terverifikasi.
- Laporan retur: `purchase_returns`, `sale_returns`, dan detailnya yang berstatus terverifikasi.
- Informasi utang/piutang: transaksi pembelian/penjualan dikurangi pembayaran dan retur yang telah diverifikasi.
- Laporan keuangan: `journal_entries` dan `chart_of_accounts`. `journal_entries` adalah catatan akuntansi transaksi, bukan tabel laporan.
- Deteksi anomali: dihitung dari data transaksi yang relevan saat diminta.
- Stock Card: mutasi dan saldo dihitung dari detail pembelian, detail retur pembelian, detail penjualan, dan detail retur penjualan. Tampilan layer FIFO yang masih tersisa juga diambil melalui query.

### Tabel pendukung FIFO bukan tabel laporan

`inventory_layers` dan `inventory_layer_consumptions` tetap digunakan sebagai catatan operasional untuk menjaga urutan biaya FIFO, alokasi layer pada penjualan, dan pengembalian barang ke layer asal ketika terjadi retur penjualan. Kedua tabel tersebut bukan hasil laporan dan bukan tabel Stock Card. Stock Card tetap dihitung saat dibuka dari data transaksi dan catatan FIFO tersebut.

Karena laporan bersifat query-only, membuka atau memfilter laporan tidak boleh menambah, mengubah, atau menghapus baris data transaksi maupun membuat baris laporan baru.
