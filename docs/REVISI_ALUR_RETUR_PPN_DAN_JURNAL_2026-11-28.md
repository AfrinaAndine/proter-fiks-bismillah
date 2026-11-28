# Revisi Alur Retur, Beban Operasional, dan PPN — 28 November 2026

## Aturan transaksi
- Retur penjualan tidak memakai proses verifikasi. Saat disimpan, status langsung `verified`, FIFO mengembalikan barang ke layer asal, dan jurnal retur serta pembalikan HPP langsung dicatat.
- Beban operasional tidak memakai proses verifikasi. Saat disimpan, status langsung `verified` dan jurnal beban langsung dicatat.
- Pembelian, penjualan, dan retur pembelian tetap melalui alur verifikasi yang sudah ada.

## PPN
- Pembelian dan penjualan tetap menghitung PPN 11% sesuai aturan yang sudah berjalan di service transaksi.
- Retur pembelian dan retur penjualan menyimpan `tax_mode`, `taxable_amount` (DPP), `tax_rate`, `tax_amount`, dan `total`.
- Tarif dan PPN retur diturunkan secara proporsional dari faktur asal; diskon dan biaya angkut faktur pembelian ikut diperhitungkan dalam pembentukan DPP.
- PPN retur tidak ditentukan dari input bebas pengguna agar konsisten dengan faktur sumber.

## Catatan jurnal dan COA
Master COA di source ini belum memiliki akun khusus PPN Masukan dan PPN Keluaran. Karena kode akun perusahaan belum disediakan, revisi ini tidak menambahkan kode COA rekaan. Nilai PPN tersimpan dan ditampilkan terpisah pada transaksi, sedangkan jurnal masih menggunakan pasangan akun yang telah tersedia di konfigurasi. Untuk jurnal PPN yang terpisah, akun PPN Masukan dan PPN Keluaran harus ditetapkan dahulu oleh perusahaan.

## Migrasi
Setelah mengganti source, jalankan `php artisan migrate` untuk menambahkan kolom PPN pada tabel retur. Jangan gunakan `migrate:fresh` pada database berisi data.

## Data lama
Retur penjualan lama yang sudah berstatus `pending` tidak otomatis diproses oleh revisi ini. Jangan mengubah statusnya secara manual; periksa terlebih dahulu apakah stok FIFO dan jurnalnya sudah pernah diproses agar tidak terjadi pencatatan ganda.
