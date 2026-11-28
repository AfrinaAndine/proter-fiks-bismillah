# Konfigurasi Jurnal VOGILE Tanpa Tabel Mapping dan Tanpa system_key

Aturan pasangan debit dan kredit ditulis pada `config/vogile_journal.php`. Tidak ada tabel `transaction_account_mappings` dan tidak ada kolom `system_key` pada Master COA.

Konfigurasi PHP menyimpan nama akun yang harus ditemukan pada kolom `name` di tabel `chart_of_accounts`. Saat jurnal dibentuk, aplikasi mencari akun aktif berdasarkan nama tersebut dan mengambil `code` terkini dari baris COA. Dengan demikian, perubahan kode COA oleh Owner tetap diikuti jurnal berikutnya tanpa kolom identitas tambahan.

**Catatan pemeliharaan:** nama akun yang menjadi acuan konfigurasi harus dipertahankan. Jika nama akun sistem diubah oleh Owner, nama yang sama juga harus diperbarui pada `config/vogile_journal.php`. Kode akun tetap boleh berubah.

Untuk beban operasional, form mengirim `code` akun COA yang dipilih. Debit menggunakan akun tersebut secara langsung, sedangkan kredit menggunakan akun Kas yang ditemukan dari Master COA berdasarkan nama pada konfigurasi.

Migration `2026_11_23_000500_remove_system_key_from_chart_of_accounts.php` menghapus kolom `system_key` lama jika ada. Migration historis `000400` dipertahankan sebagai no-op agar instalasi baru tidak membuat kolom tersebut.
