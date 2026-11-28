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
transaction_account_mappings'
users'

PHP lint:
No syntax errors detected in tests/Feature/VogileReportsQueryOnlyTest.php
