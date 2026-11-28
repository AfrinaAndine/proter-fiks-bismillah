# Catatan Revisi Login VOGILE

## Perubahan

1. Pemilihan tujuh role tetap berasal dari dropdown Login di halaman utama.
2. Navbar halaman utama diselaraskan ke navy VOGILE (`#172B4D`) dengan tombol Login teal (`#168C8C`).
3. Setiap halaman login mengirim slug role (misalnya `owner` atau `sales`), bukan label tampilan. Server menerjemahkan slug ke nama role yang telah ditetapkan.
4. Login memeriksa tiga sumber sekaligus: role akun Spatie, role pada Master Data Karyawan, serta status aktif dan hubungan akun-karyawan. Akun harus mempunyai tepat satu role yang sesuai.
5. Login gagal jika role pilihan tidak cocok dengan akun atau data Master Karyawan tidak konsisten. Sesi autentikasi yang gagal setelah password benar diakhiri dan token sesi diperbarui.
6. Setelah autentikasi valid, pengguna langsung diarahkan ke `/dashboard`. Konten dashboard dan menu tetap mengikuti permission akun.
7. Tidak ada verifikasi email, OTP, atau aktivasi email di alur login.
8. Form login menampilkan tombol sesuai role, misalnya `Masuk sebagai Owner`.

## Pengujian yang ditambahkan

- Seluruh tujuh halaman login menampilkan slug role yang sesuai pada form.
- Login Owner tanpa verifikasi email.
- Penolakan role yang berbeda dari akun.
- Penolakan jika role akun tidak konsisten dengan role Master Data Karyawan.
- Penolakan slug role yang tidak valid.

## Cara menerapkan

Salin seluruh isi paket ke salinan proyek VOGILE yang sedang digunakan, dengan mengganti file yang sama. Pertahankan `.env`, database, dan seluruh data lokal. Tidak ada migration baru dalam revisi login ini. Setelah menyalin, jalankan:

```bash
php artisan optimize:clear
php artisan test --filter=VogileAuthFlowTest
```

Pastikan role dan permission sudah tersedia melalui seeder, serta akun Owner sudah dibuat/ditautkan menggunakan `php artisan vogile:setup-owner` bila belum. Jangan menjalankan `migrate:fresh`.

## Batas pemeriksaan

Sintaks PHP dapat diperiksa pada paket. Pengujian runtime Laravel belum dijalankan di lingkungan penyusunan paket karena dependency `vendor` dan driver PDO database tidak tersedia. Jalankan pengujian pada lingkungan proyek lokal.
