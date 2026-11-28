# Patch Jurnal Umum dan Laporan Keuangan

Patch ini disiapkan untuk source VOGILE versi Laravel 12 yang masih menggunakan Spatie Permission pada folder kerja `vogile_login_fix` (bukan refaktor Employee–Role Many-to-Many yang berbeda).

## Perubahan utama

1. Jurnal Umum dipisahkan ke `JournalController@index` dan ditampilkan read-only di `/journals` (`journals.index`). Route lama `/reports/financial` diarahkan ke Jurnal Umum untuk kompatibilitas.
2. JournalPostingService menolak posting dari sumber transaksi yang belum `verified` dan mencegah posting pasangan jurnal ganda.
3. Beban operasional yang dibuat Kasir dan retur penjualan yang dibuat Admin Penjualan berstatus `pending`; stok/jurnal retur dan jurnal beban baru diproses setelah persetujuan.
4. Ditambahkan migration metadata pemeriksaan untuk `operational_expenses` (`reviewed_by`, `reviewed_at`, `rejection_reason`).
5. Buku Besar menampilkan blok banyak akun dengan saldo awal, mutasi, referensi, dan saldo berjalan sesuai contoh.
6. Laporan Laba Rugi dan Laporan Posisi Keuangan ditata mengikuti template yang diberikan, dengan sumber query dari jurnal dan COA.
7. Laba setelah pajak hanya ditampilkan bila jurnal pajak periode tersebut benar-benar tersedia; pajak tidak diperkirakan.
8. Neraca membandingkan nilai layer FIFO dengan akun kontrol Persediaan dan memberi peringatan jika tidak cocok.
9. Ditambahkan pengujian untuk jurnal hanya setelah verifikasi, tax posting, dan tampilan jurnal umum.

## Cara memasang

1. Backup folder proyek dan export database MySQL terlebih dahulu.
2. Ekstrak patch ke folder proyek; jangan timpa `.env` atau `vendor`.
3. Jalankan:

```powershell
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=VogileAccessSeeder
php artisan test --filter=VogileJournalApprovalAndControllerTest
php artisan test --filter=VogileFinancialReportsTest
php artisan test
```

Tidak perlu `migrate:fresh`. Migration baru menambahkan kolom verifikasi pada tabel beban operasional. Jika migration sudah tercatat `Ran`, Laravel tidak menjalankannya ulang.

## Keputusan bisnis yang harus dikonfirmasi

- Retur penjualan: Kepala Admin sebagai pemeriksa.
- Beban operasional: Owner sebagai pemeriksa.

Kedua penetapan tersebut sementara dan harus disesuaikan jika dosen/perusahaan menetapkan verifier lain.

## Batasan

- PHPUnit runtime belum dijalankan dari lingkungan pembuat patch karena dependency `vendor` dan driver database runtime tidak tersedia di lingkungan tersebut. Pemeriksaan sintaks PHP dilakukan terhadap source.
- Laporan adalah laporan internal berbasis data yang tersedia, bukan satu set lengkap laporan keuangan PSAK.
- Jurnal saldo awal persediaan memerlukan akun lawan yang ditentukan berdasarkan saldo awal perusahaan; sistem tidak mengarang akun lawan.
