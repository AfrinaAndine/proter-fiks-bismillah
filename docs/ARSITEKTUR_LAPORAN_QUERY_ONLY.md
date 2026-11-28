# Arsitektur Laporan VOGILE: Query-only

## Aturan

Laporan bukan master data dan bukan transaksi. VOGILE tidak menyimpan hasil laporan ke tabel database. Setiap halaman laporan menjalankan query terhadap tabel sumber dan membentuk hasilnya saat diminta.

## Sumber data

| Laporan | Sumber query |
|---|---|
| Pembelian | `purchases`, `purchase_details`, `suppliers` |
| Penjualan | `sales`, `sale_details`, `customers` |
| Retur | `purchase_returns`, `purchase_return_details`, `sale_returns`, `sale_return_details` |
| Utang | Pembelian terverifikasi, pembayaran utang terverifikasi, retur pembelian terverifikasi |
| Piutang | Penjualan terverifikasi, pembayaran piutang terverifikasi, retur penjualan terverifikasi |
| Stock Card | Detail pembelian, detail retur pembelian, detail penjualan, detail retur penjualan, dan catatan layer FIFO |
| Jurnal/laporan keuangan | `journal_entries` dan `chart_of_accounts` |
| Deteksi anomali | Query transaksi yang menjadi objek analisis |

## Tabel FIFO bukan tabel laporan

- `inventory_layers` menyimpan layer biaya persediaan yang dibentuk saat pembelian disetujui dan perubahan sisa layer akibat penjualan/retur.
- `inventory_layer_consumptions` menyimpan jejak alokasi kuantitas dan biaya layer ke detail penjualan, serta kuantitas yang dikembalikan.

Kedua tabel tersebut adalah catatan operasional untuk menjaga ketepatan metode FIFO dan jejak audit. Keduanya tidak menyimpan hasil Stock Card. Stock Card tetap merupakan hasil query yang dirangkai dan dihitung saat halaman dibuka.

## Larangan

Jangan menambahkan tabel seperti `reports`, `stock_cards`, `stock_card_movements`, `purchase_reports`, `sales_reports`, `payable_reports`, `receivable_reports`, atau tabel snapshot laporan. Membuka, memfilter, atau mencetak laporan tidak boleh membuat atau mengubah baris laporan di database.
VOGILE - AUDIT LAPORAN QUERY-ONLY
=================================

Tabel laporan khusus yang dilarang (reports, stock_cards, dan tabel snapshot sejenis): tidak ditemukan pada migration source.

Tabel operasional FIFO yang tetap digunakan:
- inventory_layers: layer kuantitas dan biaya pembelian per barang.
- inventory_layer_consumptions: jejak alokasi layer ke penjualan dan retur penjualan.

Halaman laporan membaca data sumber melalui query. Tidak ada penyimpanan hasil laporan.

Tabel yang dibuat oleh seluruh migration:
cache'
cache_locks'
chart_of_accounts'
code_sequences'
customers'
employee_change_logs'
employees'
failed_jobs'
inventory_layer_consumptions'
inventory_layers'
job_batches'
jobs'
journal_entries'
model_has_permissions'
model_has_roles'
operational_expenses'
password_reset_tokens'
payable_payments'
permissions'
products'
purchase_details'
purchase_return_details'
purchase_returns'
purchases'
receivable_payments'
role_has_permissions'
roles'
sale_details'
sale_return_details'
sale_returns'
sales'
sessions'
suppliers'
konfigurasi jurnal pada kode program'
users'

PHP lint:
No syntax errors detected in tests/Feature/VogileReportsQueryOnlyTest.php

## Laporan Keuangan: Buku Besar, Laba Rugi, dan Neraca

Tiga laporan keuangan disajikan sebagai query/projection dari `journal_entries` yang dihubungkan dengan `chart_of_accounts`. Tidak ada tabel penyimpanan `general_ledgers`, `income_statements`, `balance_sheets`, atau tabel laporan lainnya.

### Buku Besar
- Memilih satu akun COA dan periode tanggal.
- Saldo awal dihitung dari total debit/kredit akun sebelum tanggal awal periode.
- Mutasi periode ditampilkan berurutan berdasarkan tanggal dan ID jurnal.
- Saldo berjalan menggunakan saldo normal yang tercatat di COA: debit-normal menggunakan debit dikurangi kredit, sedangkan kredit-normal menggunakan kredit dikurangi debit.
- Total debit, total kredit, dan saldo akhir dihitung saat laporan dibuka.

### Laporan Laba Rugi
- Mengambil akun kategori `Pendapatan`, `Kontra Pendapatan`, dan `Beban`.
- Pendapatan usaha diklasifikasikan dari `account_group = Pendapatan Usaha`.
- Kontra pendapatan mengurangi pendapatan usaha.
- HPP diklasifikasikan dari `account_group = Beban Pokok Penjualan`.
- Beban operasional diklasifikasikan dari `account_group = Beban Operasional`.
- Pendapatan dan beban pada kelompok lain ditampilkan sebagai pendapatan/beban di luar usaha atau lainnya.
- Laba/rugi bersih dihitung dari pendapatan usaha bersih dikurangi HPP dan beban operasional, ditambah pendapatan lain, lalu dikurangi beban lain.

### Laporan Neraca
- Mengambil saldo kumulatif setiap akun sampai tanggal laporan.
- Aset dihitung sebagai kategori `Aset` dikurangi `Kontra Aset`.
- Liabilitas menggunakan kategori `Liabilitas`.
- Ekuitas dihitung dari kategori `Ekuitas` dikurangi `Kontra Ekuitas`, kemudian ditambah laba/rugi tahun berjalan.
- Laba/rugi tahun berjalan dihitung dari 1 Januari sampai tanggal laporan. Ini mengasumsikan tahun buku kalender dan jurnal penutupan tahun sebelumnya telah dicatat jika diperlukan.
- Sistem menampilkan selisih aset terhadap liabilitas dan ekuitas. Sistem tidak membuat jurnal penyeimbang otomatis.

Seluruh laporan bersifat read-only. Query hanya membaca jurnal dan COA, dan tidak menulis hasil laporan ke database.
