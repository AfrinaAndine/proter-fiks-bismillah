# Revisi PPN Retur Pembelian dan Retur Penjualan

## Aturan perhitungan

PPN untuk retur pembelian maupun retur penjualan dihitung sebesar 11% dari DPP transaksi retur itu sendiri. Sistem tidak lagi menyalin atau membagi nominal `tax_amount` dari faktur asal.

- **Retur pembelian:** DPP retur dihitung proporsional dari nilai barang yang diretur, termasuk alokasi biaya angkut dan pengurang diskon pembelian dari faktur asal. PPN = DPP retur x 11%.
- **Retur penjualan:** DPP retur dihitung dari nilai barang yang diretur setelah alokasi diskon penjualan. PPN = DPP retur x 11%.
- **Total retur:** DPP retur + PPN retur.

Perhitungan dilakukan di server. Form hanya menampilkan estimasi yang mengikuti rumus yang sama.

## Perubahan kode

- `app/Services/PurchaseReturnService.php`
- `app/Services/SaleReturnService.php`
- `resources/views/purchase-returns/create.blade.php`
- `resources/views/sale-returns/create.blade.php`
- `app/Http/Controllers/PurchaseReturnController.php`
- `app/Http/Controllers/SaleReturnController.php`
- Pengujian retur pembelian dan retur penjualan

Tidak ada migration baru pada revisi ini karena kolom `taxable_amount`, `tax_rate`, dan `tax_amount` telah tersedia pada migration PPN retur sebelumnya.

## Penerapan

Backup project dan database, ganti source dengan isi ZIP revisi ini, lalu jalankan:

```bash
php artisan optimize:clear
php artisan test --filter=VogilePurchaseReturnDocumentUploadTest
php artisan test --filter=VogileFifoInventoryTest
```
