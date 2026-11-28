# Revisi Upload Faktur Retur Pembelian

Tanggal: 28 November 2026

## Perubahan

- Form Input Retur Pembelian menyediakan unggah faktur retur dari pemasok.
- Lampiran bersifat opsional agar transaksi retur lama tetap dapat dibuat tanpa dokumen.
- Format yang diterima: PDF, JPG, JPEG, PNG, dan WEBP.
- Ukuran file maksimum: 10 MB.
- File disimpan pada disk lokal privat di folder `purchase-return-invoices`, bukan pada direktori publik.
- Nama file asli disimpan terpisah agar dapat ditampilkan kepada pengguna.
- Daftar Retur Pembelian menampilkan tautan unduh bila lampiran tersedia.
- Unduh dokumen dibatasi untuk pengguna yang memiliki izin `purchase-returns.manage` atau `purchase-returns.verify`.
- Status retur, verifikasi Kepala Admin, perhitungan DPP/PPN, dan mutasi FIFO tidak diubah oleh penambahan lampiran.

## Database

Migration baru: `2026_11_28_000300_add_return_invoice_document_to_purchase_returns.php`

Kolom baru pada tabel `purchase_returns`:

- `return_invoice_path`
- `return_invoice_original_name`

Kedua kolom nullable agar data retur yang sudah ada tetap kompatibel.

## Penerapan

Jalankan dari direktori proyek:

```bash
php artisan migrate
php artisan optimize:clear
```

Jangan menjalankan `migrate:fresh` pada database yang berisi data transaksi.
