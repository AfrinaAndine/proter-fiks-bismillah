# Revisi Verifikasi Dokumen Pembelian dan Retur Pembelian — 28 November 2026

## Aturan tampilan verifikasi
- Verifikasi pembelian dilakukan dari daftar pembelian dengan membuka dokumen struk/faktur yang diunggah pada transaksi pembelian.
- Verifikasi retur pembelian dilakukan dari daftar retur dengan membuka faktur retur yang diunggah pada transaksi retur.
- Tautan dokumen dibuka pada tab baru dan disajikan inline agar PDF/gambar dapat dilihat sebelum pemeriksa kembali ke daftar untuk menyetujui atau menolak.
- Jika dokumen belum diunggah, daftar menampilkan informasi "Dokumen belum diunggah". Lampiran tetap opsional sesuai alur upload yang sudah ada.
- Halaman detail pembelian dihapus; setelah input pembelian, pengguna kembali ke daftar pembelian.
- Halaman detail tetap digunakan pada verifikasi pembayaran hutang dan pembayaran piutang.

## Keamanan
- File tetap tersimpan pada disk privat `local`.
- Endpoint preview tetap dilindungi permission `purchases.manage|purchases.verify` atau `purchase-returns.manage|purchase-returns.verify`.
- Respons menggunakan `Content-Disposition: inline` dan `X-Content-Type-Options: nosniff`.

## Berkas yang disesuaikan
- `routes/web.php`
- `app/Http/Controllers/PurchaseController.php`
- `app/Http/Controllers/PurchaseReturnController.php`
- `resources/views/purchases/index.blade.php`
- `resources/views/purchase-returns/index.blade.php`
- Pengujian upload dokumen pembelian dan retur pembelian.
