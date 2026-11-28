# Faktur Penjualan Otomatis VOGILE

## Perilaku
- Form Input Penjualan tidak meminta No. Faktur.
- Nomor dibuat oleh `CodeGeneratorService::nextReceiptNumber()` saat `SaleService` menyimpan transaksi.
- Nomor ditulis ke `sales.receipt_number` yang memiliki unique index.
- Detail faktur dibaca dari `sales`, `sale_details`, `customers`, `products`, dan data pengguna/karyawan pembuat transaksi. Tidak dibuat tabel faktur terpisah dan tidak menyimpan PDF, sehingga sumber data faktur tetap mengikuti transaksi.
- Nomor dan tautan Lihat Faktur muncul pada daftar Penjualan yang juga digunakan oleh halaman Verifikasi Penjualan.
- Faktur hanya dapat dicetak setelah penjualan diverifikasi; sebelum itu halaman merupakan pratinjau.

## Pola nomor
Foto contoh menunjukkan `26026374 - 21`. Nilai default pertama adalah `26026375 - 21`, dengan asumsi nomor pada foto merupakan nomor terakhir yang sudah digunakan. Atur pada `.env` sebelum transaksi nyata apabila nomor terakhir perusahaan berbeda:

```dotenv
VOGILE_RECEIPT_START=26026375
VOGILE_RECEIPT_SUFFIX=21
```

Counter disimpan di `code_sequences` dengan kunci `receipt` dan dikunci dalam transaksi untuk menghindari nomor ganda ketika beberapa transaksi disimpan bersamaan. Nomor yang sudah ada di tabel `sales` juga diperiksa.

## Master Pelanggan
Kolom `customers.address` ditambahkan melalui migration `2026_11_28_000100_add_address_to_customers.php`. Alamat bersifat opsional dan dapat dilengkapi melalui Master Pelanggan. Jika kosong, faktur menampilkan keterangan bahwa alamat belum diisi.

## Jatuh tempo
- Penjualan tunai: jatuh tempo sama dengan tanggal transaksi (`00 HARI`).
- Penjualan kredit: pengguna wajib memilih tanggal jatuh tempo yang tidak lebih awal dari tanggal transaksi.

## Tata letak faktur
Faktur memakai kertas landscape dengan identitas perusahaan, penerima/alamat, No. Faktur, tanggal, jatuh tempo, salesman, page, kolom kode/nama/qty/U-M/harga, Disc1/Disc2/Disc Promo/Disc3, Amount, total, PPN, ketentuan pembayaran dan tanda tangan. Diskon penjualan nominal pada header dialokasikan proporsional ke kolom Disc Promo per baris untuk menampilkan total nilai DPP secara konsisten. Disc1, Disc2, dan Disc3 ditampilkan 0 karena transaksi saat ini belum menyimpan jenis diskon persentase terpisah.

## Penerapan
Backup proyek dan database; salin patch atau gunakan full source; jangan menimpa `.env` lokal; jalankan `php artisan migrate`, `php artisan optimize:clear`, kemudian `php artisan test`. Jangan menjalankan `migrate:fresh` pada database yang berisi data.
