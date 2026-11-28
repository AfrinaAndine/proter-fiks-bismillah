# Patch VOGILE — Mapping Jurnal Menggunakan Master COA Saja

## Perubahan
- Menghapus seluruh ketergantungan aplikasi pada kolom `system_key`.
- Jurnal mengambil akun dari tabel `chart_of_accounts` berdasarkan nama akun yang didefinisikan di `config/vogile_journal.php`.
- Kode COA tetap boleh diubah Owner; jurnal berikutnya mengambil kode terbaru dari baris COA yang sama.
- Form beban mengirim kode COA terpilih, bukan system key.
- Dropdown pembayaran utang dan pemeriksaan kesiapan laporan juga membaca COA berdasarkan nama.
- Migration `2026_11_23_000500_remove_system_key_from_chart_of_accounts.php` menghapus kolom lama bila ada. Migration lama `000400` dipertahankan sebagai no-op untuk menjaga urutan riwayat migration.
- SQL dan seeder COA hanya mengisi kolom asli Master COA; tidak membuat kolom/tabel tambahan.

## Cara memasang
1. Backup source code dan database MySQL `vogile`.
2. Ekstrak isi patch ke root proyek Laravel, misalnya `D:\xampp\htdocs\vogile_login_fix`, lalu replace file yang sama.
3. Pertahankan `.env`, `vendor`, dan data database yang sudah ada.
4. Jalankan:

```powershell
php artisan optimize:clear
php artisan migrate
```

5. Pastikan kolom lama sudah tidak ada dengan menjalankan di phpMyAdmin:

```sql
SHOW COLUMNS FROM chart_of_accounts LIKE 'system_key';
```

Hasil yang diharapkan: tidak ada baris yang dikembalikan.

6. Jalankan pengujian:

```powershell
php artisan test --filter=VogileOwnerPaymentsAndExpenseJournalTest
php artisan test --filter=VogileMasterTransactionAccessRulesTest
```

Tidak perlu mengimpor ulang dump COA yang sudah ada. File `VOGILE_COA_MySQL.sql` baru hanya untuk pengisian COA pada instalasi yang belum memiliki akun; script melewati akun yang sudah ada berdasarkan kode atau nama.

## Catatan desain
Mapping PHP memakai nama akun sebagai referensi ke satu-satunya tabel COA. Karena itu, kode akun boleh berubah tanpa memutus mapping. Jika nama akun yang menjadi acuan konfigurasi diubah, sesuaikan juga nama tersebut pada `config/vogile_journal.php`. Jangan jalankan `migrate:fresh` pada database aktif.
