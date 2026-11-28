# VOGILE — PT Inti Sukses Sumatera

VOGILE adalah aplikasi pengelolaan operasional dan pencatatan akuntansi berbasis Laravel 12 untuk mendukung transaksi pembelian langsung (tanpa Purchase Order), penjualan, persediaan FIFO per barang, pembayaran, beban, dan laporan perusahaan.

## Teknologi

- PHP 8.2+ dan Laravel 12
- MySQL 8.0 / InnoDB
- Blade, Livewire 3, Tailwind CSS, Alpine.js
- Eloquent ORM dan Spatie Laravel Permission
- Vite untuk aset frontend

## Kebutuhan instalasi

- PHP 8.2+ dengan ekstensi Laravel yang diperlukan, termasuk `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `tokenizer`, `xml`, dan `ctype`.
- Composer 2.
- Node.js dan npm.
- MySQL 8.0 / InnoDB.

## Instalasi baru (XAMPP atau Laragon)

1. Salin `.env.example` menjadi `.env`.
2. Buat database MySQL bernama `vogile`.
3. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env`.
4. Pasang dependency PHP:

   ```bash
   composer install
   ```

5. Buat application key hanya untuk instalasi baru:

   ```bash
   php artisan key:generate
   ```

6. Jalankan migration dan seeder role/permission:

   ```bash
   php artisan migrate
   php artisan db:seed
   ```

7. Buat akun Owner pertama melalui perintah interaktif:

   ```bash
   php artisan vogile:setup-owner
   ```

   Perintah meminta nama, email perusahaan, nomor kontak opsional, username, dan password. Password dimasukkan tersembunyi di terminal. Owner langsung dapat login tanpa verifikasi email.

8. Pasang dan build aset frontend:

   ```bash
   npm install
   npm run build
   ```

9. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

## Update source pada proyek yang sudah ada

1. Cadangkan folder proyek dan database.
2. Pertahankan file `.env` lokal. Jangan menimpa `APP_KEY` atau konfigurasi MySQL.
3. Gabungkan perubahan source dan migration dari paket revisi.
4. Jalankan `composer install` bila dependency berubah.
5. Periksa migration terlebih dahulu:

   ```bash
   php artisan migrate:status
   ```

6. Setelah memastikan backup dan koneksi database benar, jalankan migration baru:

   ```bash
   php artisan migrate
   ```

7. Seed role/permission jika dibutuhkan:

   ```bash
   php artisan db:seed --class=VogileAccessSeeder
   ```

8. Build aset dan bersihkan cache aplikasi bila perlu:

   ```bash
   npm install
   npm run build
   php artisan optimize:clear
   ```

Jangan menjalankan `php artisan migrate:fresh`, `db:wipe`, atau perintah penghapusan data pada database yang sudah dipakai.

## Registrasi karyawan

1. Owner login dan menambahkan karyawan pada Master Data Karyawan.
2. Owner menetapkan salah satu dari tujuh role.
3. Karyawan membuka menu Registrasi dan memasukkan kode karyawan, email perusahaan, username, dan password.
4. Sistem mencocokkan kode serta email dengan Master Data Karyawan.
5. Role akun diberikan otomatis sesuai role yang ditentukan Owner. Tidak ada pilihan role pada formulir.
6. Tidak ada verifikasi email atau OTP. Akun dapat digunakan setelah registrasi berhasil.

Registrasi umum tanpa data karyawan aktif yang cocok tidak diperbolehkan.

## Role dan alur verifikasi

- Admin Pembelian menginput pembelian langsung tanpa Purchase Order, retur pembelian, dan pembayaran utang. Kepala Admin memverifikasinya.
- Sales menginput penjualan dan pembayaran piutang. Admin Penjualan memverifikasi penjualan; Admin Piutang memverifikasi pembayaran piutang.
- Admin Penjualan mengelola retur penjualan.
- Kasir menginput beban operasional.
- Owner mengelola COA dan Master Data Karyawan serta melihat laporan yang disediakan untuk Owner.

## Ketentuan bisnis yang belum ditetapkan

FIFO per barang sudah menjadi metode persediaan VOGILE. Tarif pajak, diskon/termin yang belum dikonfirmasi, saldo awal persediaan, mapping COA/jurnal, serta provider OCR tidak boleh diasumsikan. Stok lama yang belum memiliki layer FIFO harus direkonsiliasi menggunakan data kuantitas dan biaya yang benar. Periksa `docs/STATUS_AUDIT.md` dan `docs/PANDUAN_PEMBELIAN_FIFO.md`.

## Persediaan FIFO

Kartu stok dihitung per barang. Pembelian terverifikasi membentuk layer biaya, penjualan terverifikasi mengambil layer terlama, retur pembelian mengurangi layer dari faktur asal, dan retur penjualan mengembalikan barang ke layer yang dikonsumsi. Bila saldo stok lama belum memiliki layer FIFO, lakukan rekonsiliasi jumlah dan biaya perolehan terlebih dahulu; sistem tidak membuat biaya saldo awal secara otomatis.

## Deteksi anomali

Owner dapat membuka halaman Deteksi Anomali. Saat ini pemeriksaan awal menggunakan metode statistik Interquartile Range (IQR) pada nominal transaksi pembelian, penjualan, dan beban operasional. Setiap kelompok membutuhkan minimal lima transaksi. Hasil merupakan indikasi nominal yang tidak biasa untuk ditinjau manusia, bukan bukti fraud atau pengganti sistem AI eksternal.

## Pengujian

Jalankan pengujian pada lingkungan lokal yang sudah terpasang dependency dan driver database:

```bash
php artisan test
```

Periksa juga migration dan akses database sebelum menguji transaksi. Jangan menguji pada database produksi tanpa backup.

## Catatan keamanan

Jangan membagikan file `.env` karena dapat berisi kredensial lokal, password database, dan application key. Paket source tidak memuat `.env`, `.git`, `vendor`, atau `node_modules`. Jalankan `composer install` jika folder `vendor` belum tersedia pada komputer lokal.


## Saldo awal Master Data Barang dan FIFO

Saldo awal persediaan diinput satu kali ketika membuat Master Data Barang. Jika kuantitas awal lebih dari nol, tanggal saldo awal dan harga perolehan per unit wajib diisi agar sistem dapat membentuk layer FIFO pembuka. Setelah barang disimpan, saldo awal dan saldo berjalan hanya dapat dilihat dari Master Data Barang; nilainya tidak dapat diedit. Saldo berjalan berubah melalui transaksi yang disetujui. Rincian implementasi tersedia pada `docs/SALDO_AWAL_MASTER_BARANG_FIFO.md`.

## Revisi Pembayaran Utang, Beban, dan Jurnal COA

Lihat `docs/REVISI_PEMBAYARAN_UTANG_BEBAN_JURNAL.md` untuk aturan terbaru:
- Kepala Admin menginput sekaligus memverifikasi pembayaran utang. Owner tidak memiliki akses ke menu atau tindakan pembayaran utang.
- Pembayaran utang memilih sumber dana Kas atau Bank.
- Nama menu/halaman pemeriksa diawali “Verifikasi”.
- Form beban operasional hanya meminta jenis beban, tanggal, total, dan keterangan; akun COA ditentukan otomatis.
- Seed Master COA MySQL tersedia di `VOGILE_COA_MySQL.sql`. Pasangan akun jurnal ditetapkan di `config/vogile_journal.php` dan menggunakan system key stabil pada satu-satunya master akun, yaitu tabel COA. Tidak ada tabel mapping akun.

## Konfigurasi jurnal dan Master COA

- Tidak ada tabel `transaction_account_mappings`.
- Tidak ada kolom `system_key` pada `chart_of_accounts`.
- Pasangan akun jurnal ditentukan pada `config/vogile_journal.php` berdasarkan nama akun Master COA.
- Kode COA dapat diubah Owner; aplikasi mengambil kode terbaru dari baris COA.
- Jika nama akun yang dipakai konfigurasi diubah, perbarui nama acuannya di file konfigurasi.
- Form beban mengirim kode COA yang dipilih dan membentuk jurnal debit ke akun tersebut serta kredit ke akun Kas.

## Revisi 28 November 2026 — Piutang dan laporan jurnal

- Admin Piutang memiliki dua menu terpisah: **Pembayaran Piutang** untuk input/riwayat dan **Verif Piutang** untuk antrean pengajuan berstatus pending.
- Kepala Admin dan Admin Piutang dapat memverifikasi pembayaran yang mereka input sendiri sesuai alur kerja masing-masing. Aturan maker-checker transaksi lainnya tetap berlaku.
- Setelah pembayaran piutang disetujui atau ditolak, aplikasi kembali ke antrean **Verif Piutang**.
- Pada Buku Besar, kolom **Keterangan** menampilkan nama akun dan kolom **Ref** menampilkan kode akun.
- Pada Jurnal Umum, seluruh baris debit ditampilkan lebih dahulu untuk setiap transaksi, baru disusul seluruh baris kredit. Jurnal penjualan dan retur penjualan tetap dikelompokkan bersama baris HPP/persediaannya.
- Tidak ada migration database baru untuk revisi ini.

## Revisi pasangan akun PPN

Pasangan akun PPN pada jurnal otomatis selalu menggunakan akun Kas, baik transaksi tunai maupun kredit. Akun Piutang Usaha dan Utang Usaha tetap digunakan untuk pencatatan DPP transaksi kredit, tetapi tidak digunakan sebagai pasangan akun PPN.

- Pembelian: Debit PPN Masukan, Kredit Kas.
- Retur pembelian: Debit Kas, Kredit PPN Masukan.
- Penjualan: Debit Kas, Kredit PPN Keluaran.
- Retur penjualan: Debit PPN Keluaran, Kredit Kas.

Perubahan konfigurasi berada pada `config/vogile_journal.php`. Jurnal transaksi yang sudah pernah terbentuk tidak diubah otomatis; konfigurasi ini berlaku saat jurnal transaksi baru dibentuk.
