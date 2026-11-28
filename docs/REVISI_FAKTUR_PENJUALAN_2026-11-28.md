# Revisi Faktur Penjualan — 28 November 2026

## Perubahan tampilan
- Kolom Kode diperlebar agar kode barang 20 digit tidak membungkus dan tidak bertabrakan dengan Nama Produk.
- Lebar seluruh kolom tabel disusun ulang hingga proporsional dan tetap menggunakan data transaksi yang sama.
- Header penerima dan metadata faktur dirapikan agar label serta nilainya sejajar.
- Bagian total, ketentuan pembayaran, dan tanda tangan diberi jarak serta perataan yang konsisten.
- Header tabel tidak lagi memakai perilaku sticky pada halaman faktur.
- Tata letak cetak tetap menggunakan kertas A4 landscape dan ukuran huruf disesuaikan untuk cetak.
- Versi URL CSS diperbarui agar browser memuat stylesheet hasil revisi.

## Perhitungan PPN
PPN tetap 11% dan dihitung di server dari nilai penjualan setelah diskon transaksi (DPP), sebelum PPN ditambahkan.

Rumus: `DPP = subtotal barang - diskon penjualan`; `PPN = DPP x 11%`; `Total penjualan = DPP + PPN`.

Contoh dari screenshot: DPP Rp95.000; PPN 11% = Rp10.450; total akhir Rp105.450.

Nilai PPN dan total di faktur tetap membaca nilai tersimpan pada transaksi agar tidak berbeda dari catatan penjualan dan jurnal.

## File yang direvisi
- `resources/views/sales/show.blade.php`
- `public/css/vogile.css`
- `resources/views/layouts/app.blade.php`
- `tests/Feature/VogileAutomaticReceiptNumberTest.php` (assertion PPN 11%)
