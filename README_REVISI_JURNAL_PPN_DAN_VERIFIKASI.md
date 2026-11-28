# Revisi Jurnal Umum, PPN, Hak Verifikasi, dan Tampilan

## Perubahan

1. Jurnal Umum hanya menyediakan filter **Dari tanggal** dan **Sampai tanggal**. Filter akun COA, jenis sumber, dan nomor sumber tidak digunakan.
2. Jarak tombol filter, tombol aksi transaksi, dan tombol verifikasi diperbaiki agar tidak saling menempel. Tombol Setujui dan formulir Tolak ditata ulang dan responsif.
3. Verifikasi pembayaran hutang hanya diberikan kepada role **Kepala Admin**.
4. Verifikasi pembayaran piutang hanya diberikan kepada role **Admin Piutang**.
5. Akun PPN Masukan dan PPN Keluaran disediakan dan dipetakan ke jurnal pembelian, penjualan, retur pembelian, dan retur penjualan.
6. Jurnal transaksi yang memiliki PPN menampilkan baris PPN tersendiri pada Jurnal Umum.

## Akun PPN yang ditambahkan

| Kode usulan | Nama akun | Kategori | Saldo normal |
|---|---|---|---|
| 1107 | PPN Masukan | Aset | Debit |
| 2105 | PPN Keluaran | Liabilitas | Kredit |

**Penting:** kode 1107 dan 2105 adalah usulan mengikuti urutan COA pada source, bukan kode yang telah dikonfirmasi perusahaan. Periksa Master COA di database sebelum menjalankan SQL. Jika kode tersebut sudah dipakai, sesuaikan kode di file SQL dan/atau master COA, tetapi pertahankan nama akun sesuai konfigurasi jurnal atau perbarui `config/vogile_journal.php`.

## Cara menerapkan

1. Backup folder project dan database.
2. Ganti source dengan isi ZIP revisi ini. Pertahankan `.env` dan database.
3. Pastikan seluruh migration pada source terbaru sudah dijalankan:

   ```bash
   php artisan migrate
   ```

4. Buka phpMyAdmin, pilih database VOGILE, lalu jalankan file:

   `database/seeders/VOGILE_PPN_JOURNAL_MYSQL.sql`

   Script menambahkan dua akun PPN jika belum ada, lalu memisahkan nilai PPN pada jurnal lama yang terverifikasi dan memiliki `tax_amount` lebih dari nol. Baris dasar jurnal disesuaikan menjadi DPP, kemudian baris PPN ditambahkan. Script diakhiri pemeriksaan selisih debit dan kredit per transaksi sumber.

5. Sinkronkan permission role:

   ```bash
   php artisan db:seed --class=VogileAccessSeeder
   ```

6. Bersihkan cache Laravel:

   ```bash
   php artisan optimize:clear
   ```

## Catatan backfill jurnal lama

- Script SQL hanya membackfill transaksi yang sudah `verified` dan mempunyai `tax_amount` lebih dari nol.
- Transaksi lama dengan `tax_amount = 0` tidak dihitung ulang oleh script, karena nominal pajak historis tidak dapat dipastikan hanya dari jurnal.
- Script tidak mengubah status transaksi, stok, FIFO, atau pembayaran.
- Jalankan script setelah backup. Periksa hasil query terakhir; idealnya tidak ada baris (tidak ada selisih debit/kredit).
- Transaksi baru setelah source diterapkan akan memposting DPP dan PPN secara terpisah melalui `JournalPostingService`.

## Pemeriksaan

- Seluruh 127 file PHP pada folder `app`, `database`, dan `tests` lolos `php -l`.
- File JavaScript lolos `node --check`.
- PHPUnit belum dijalankan karena folder `vendor` tidak tersedia pada paket source yang diperiksa.
