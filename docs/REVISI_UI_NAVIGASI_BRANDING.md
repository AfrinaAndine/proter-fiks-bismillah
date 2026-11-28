# Revisi Branding dan Navigasi VOGILE

## Branding
- Menggunakan aset logo dari referensi pengguna pada `public/images/vogile-logo.jpg`.
- Logo diterapkan pada halaman utama, halaman login, halaman registrasi, halaman pemilihan role, dan sidebar aplikasi.
- Palet warna dipertahankan: Navy `#172B4D`, Teal `#168C8C`, dan Canvas `#F3F5F8`.
- Tipografi utama menggunakan Inter dengan ukuran dasar 18px. Ukuran sekunder disesuaikan untuk hierarki dan keterbacaan komponen.

## Navigasi aplikasi
- Sidebar mengelompokkan menu ke dalam Dashboard, Master Data, Transaksi, dan Laporan.
- Grup Master Data, Transaksi, dan Laporan menggunakan elemen dropdown native (`details/summary`).
- Submenu hanya dirender jika pengguna memiliki permission terkait.
- Grup otomatis terbuka ketika salah satu halaman di dalam grup sedang aktif.
- Setiap item menu dan judul grup memiliki ikon SVG lokal; tidak membutuhkan pustaka ikon eksternal.
- Menu akun pada header menyediakan informasi akun dan tombol logout.
- Sidebar menjadi panel navigasi yang dapat dibuka pada perangkat layar kecil.

## File yang diubah
- `public/css/vogile.css`
- `public/images/vogile-logo.jpg`
- `resources/views/layouts/app.blade.php`
- `resources/views/components/vogile-icon.blade.php`
- `resources/views/welcome.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/auth/role-select.blade.php`

## Pemasangan
Salin file dari patch ke direktori proyek dengan mempertahankan struktur folder. Jangan mengganti `.env`, database, atau folder `vendor`.

Tidak ada migration database baru dalam revisi UI ini.

## Catatan pengujian
Pemeriksaan sintaks pada file PHP non-Blade dan pemeriksaan statis referensi route dilakukan. Render Blade dan tampilan browser perlu diverifikasi di lingkungan Laravel lokal pengguna karena folder `vendor` tidak disertakan dalam source package.
