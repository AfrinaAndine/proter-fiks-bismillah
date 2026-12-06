# Revisi Transaksi Pajak - Beban PPh Badan Terutang (5 Desember 2026, akun COA diinput sendiri)

## Ringkasan
- Menu **Transaksi → Transaksi Pajak** hanya untuk mencatat **beban PPh Badan terutang** per tahun pajak.
- Kepala Admin memilih tahun pajak, lalu sistem menghitung **laba sebelum pajak** tahun itu dari jurnal umum dan mengusulkan nominal **22% × laba sebelum pajak**. Nominal boleh diubah (misalnya karena koreksi fiskal). Tarif bisa diganti di `config/vogile_journal.php` (`income_tax_rate`).
- Kepala Admin **memilih sendiri akun COA** di form:
  - **Akun Debit**: akun beban pajak penghasilan (hanya akun Kategori Beban dengan Kelompok Akun "Beban Pajak Penghasilan").
  - **Dibayar dari Bank/Kas** (tidak ada pencatatan utang): Dr akun beban pajak · Cr Bank/Kas.
- **Owner** memverifikasi atau menolak. Setelah diverifikasi, Laporan Laba Rugi otomatis menampilkan **Laba Setelah Pajak**, dan Kas/Bank di Neraca berkurang.
- Satu tahun pajak hanya bisa dicatat sekali (kecuali pengajuan sebelumnya ditolak).
- **Master Data → Pajak** bawaan (tarif PPN barang) tidak diubah. Kasir tetap hanya mencatat beban operasional.

## Akun COA pajak: diinput sendiri
Tidak ada akun pajak yang dibuat otomatis. Tambahkan lewat **Master COA → Tambah Akun** (kode bebas), contoh:
- **Beban Pajak Penghasilan**: Kategori Beban, saldo normal Debit, Kelompok Akun **Beban Pajak Penghasilan** (tulis persis, supaya tampil sebagai pajak di Laba Rugi).
Jika akun belum ada, form Transaksi Pajak menampilkan pesan untuk membuatnya dulu.

## File yang berubah / baru
- Baru: `app/Models/TaxTransaction.php`, `app/Http/Controllers/TaxTransactionController.php`, `app/Http/Requests/StoreTaxTransactionRequest.php`, `app/Services/TaxTransactionService.php`, `app/Support/TaxTransactionSchema.php`, `database/migrations/2026_12_05_000100` s.d. `000600`, `resources/views/tax-transactions/*`, `tests/Feature/VogileTaxTransactionTest.php`.
- Diubah: `config/vogile_journal.php`, `app/Services/JournalPostingService.php`, `app/Services/VerificationService.php`, `app/Services/CodeGeneratorService.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/journals/index.blade.php`, `database/seeders/VogileAccessSeeder.php`. (`VogileCoaSeeder.php` dan `VOGILE_COA_MySQL.sql` kembali sama dengan zip asli.)
- Hapus jika masih ada dari versi uji coba sebelumnya: `app/Models/TaxType.php`, `app/Http/Controllers/TaxTypeController.php`, `app/Http/Requests/StoreTaxTypeRequest.php`, `database/seeders/VogileTaxTypeSeeder.php`, folder `resources/views/tax-types`. File Master Pajak (`Tax.php`, `TaxController.php`, `StoreTaxRequest.php`, `resources/views/taxes/*`, Barang/Pembelian) sama dengan zip asli.

## Cara pasang
1. Backup database dan folder proyek.
2. Ekstrak zip lengkap (disarankan). Jika memakai patch, hapus juga file pada daftar "Hapus" di atas.
3. Jalankan `php artisan migrate`.
   - Database baru: membuat tabel transaksi pajak dan izin (tanpa akun COA).
   - Database yang sempat menjalankan versi uji coba sebelumnya: migration `000200`–`000500` otomatis membersihkan tabel/kolom lama dan menghapus akun yang tidak dipakai lagi (PPh 25 Dibayar di Muka, Utang PPh 21/23, Beban PBB/PKB) bila belum pernah dijurnal. Migration `000600` menghapus akun 1108, 2106, 2107, 2108, 6111, 6112, 8101 yang sempat ditambahkan otomatis, selama belum pernah dipakai jurnal/transaksi. Jika tabel transaksi pajak versi uji coba masih berisi data, migrate akan berhenti dengan pesan; hapus dulu data uji coba tersebut.
4. Jalankan `php artisan optimize:clear`.
5. Jalankan `php artisan test` (harus 103 passed).
6. Buat akun pajak di Master COA (lihat di atas).
7. Login sebagai Kepala Admin: **Transaksi → Transaksi Pajak → Catat Beban PPh Badan**. Owner memverifikasi di menu yang sama.


## Tambahan: PPh 25 dan PPh 29
- **PPh 25 (Angsuran Bulanan)**: per masa (bulan), nominal diisi sendiri. Jurnal: Dr PPh 25 Dibayar di Muka · Cr Kas/Bank.
- **PPh Badan Akhir Tahun (PPh 29)**: beban otomatis 22% × laba sebelum pajak (bisa diubah). Sistem menjumlah PPh 25 terverifikasi tahun itu; PPh 29 = beban − PPh 25.
  Jurnal: Dr Beban Pajak Penghasilan (beban setahun) · Cr PPh 25 Dibayar di Muka (total angsuran) · Cr Kas/Bank (PPh 29).
  Jika PPh 25 lebih besar dari beban (lebih bayar), tidak ada PPh 29 dan sisanya tetap di akun PPh 25 Dibayar di Muka.
- Aturan: satu PPh 25 per bulan; akhir tahun hanya sekali per tahun dan menunggu semua PPh 25 tahun itu diverifikasi; setelah akhir tahun dicatat, PPh 25 tahun itu tidak bisa ditambah.
- Akun COA yang perlu dibuat sendiri: **PPh 25 Dibayar di Muka** (Kategori Aset, Aset Lancar, nama memuat kata "PPh") dan **Beban Pajak Penghasilan** (Kategori Beban, Kelompok Akun "Beban Pajak Penghasilan").
- Migration baru: `2026_12_05_000700_add_pph25_and_pph29_to_tax_transactions` (menambah kolom prepaid_account_code, prepaid_amount).
