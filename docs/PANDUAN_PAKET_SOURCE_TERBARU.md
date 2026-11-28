# VOGILE — Paket Source Code Lengkap (Revisi UI Logo Persegi Panjang)

Paket ini berisi source code Laravel VOGILE terbaru yang tersedia pada sesi pengerjaan, termasuk revisi CRU master data, transaksi create-only, pengecualian kode COA yang dapat diubah, navigasi dropdown, ikon sidebar, font Inter, dan logo resmi dengan bentuk persegi panjang (tidak dipotong menjadi lingkaran).

## Isi paket
- `app/`, `bootstrap/`, `config/`, `database/`, `routes/`
- `resources/`, `public/`, `storage/`, `tests/`
- `composer.json`, `composer.lock`, `package.json`, `vite.config.js`, `artisan`
- Dokumentasi PRD, audit, dan aturan implementasi pada `docs/`

## File lokal yang tidak disertakan
- `.env` tidak disertakan karena berisi konfigurasi lokal dan kredensial. Salin `.env` milik proyek lokal yang sudah ada; jangan menggantinya dengan file contoh.
- `vendor/` dan `node_modules/` tidak disertakan. Buat kembali dependency dengan Composer/NPM bila diperlukan.
- Database lokal tidak disertakan. Pertahankan database VOGILE milik pengguna.

## Instalasi pada lingkungan lokal yang sudah ada
1. Cadangkan folder proyek dan database.
2. Ekstrak paket ke folder baru atau gabungkan source setelah memastikan backup tersedia.
3. Pertahankan `.env` lokal, terutama `APP_KEY` dan konfigurasi database.
4. Jalankan `composer install` jika folder `vendor/` belum tersedia.
5. Jalankan `php artisan optimize:clear` setelah database berjalan dan konfigurasi `.env` benar.
6. Periksa status migration dengan `php artisan migrate:status` sebelum menjalankan migration apa pun.
7. Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data.

## Branding logo
Logo disimpan di `public/images/vogile-logo.jpg` dan ditampilkan dengan `object-fit: contain`, tanpa `border-radius`, `clip-path`, atau mask yang memotong bentuk artwork logo. Sudut membulat pada kartu/form tetap digunakan sebagai gaya komponen UI, bukan pada gambar logo.
