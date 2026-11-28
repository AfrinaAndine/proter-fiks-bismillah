# Revisi Laporan Keuangan VOGILE

Ditambahkan tiga laporan yang sebelumnya belum tersedia:
- Buku Besar
- Laporan Laba Rugi
- Laporan Neraca

Seluruh laporan dihitung melalui query dari `journal_entries` dan `chart_of_accounts`. Tidak ada migration baru dan tidak ada tabel laporan yang dibuat.

## Pemasangan
1. Backup folder proyek.
2. Ekstrak source atau patch ke folder proyek VOGILE dengan mempertahankan `.env` dan `vendor` lokal.
3. Jalankan `php artisan optimize:clear`.
4. Jalankan `php artisan test --filter=VogileFinancialReportsTest`.
5. Jalankan `php artisan test`.

Tidak perlu menjalankan migration untuk penambahan laporan ini karena tidak ada perubahan struktur database.

## Ketentuan perhitungan
- Buku Besar memakai saldo normal akun berdasarkan COA.
- Laba Rugi mengambil kategori COA `Pendapatan`, `Kontra Pendapatan`, dan `Beban`, serta mengelompokkan akun memakai `account_group`.
- Neraca menghitung posisi akun sampai tanggal laporan. Laba tahun berjalan dihitung dari 1 Januari sampai tanggal laporan dan ditampilkan sebagai bagian ekuitas.
- Tahun buku diasumsikan Januari–Desember. Jurnal penutupan periode sebelumnya dan saldo awal harus tersedia apabila diperlukan.
- Jika neraca tidak seimbang, laporan menampilkan selisih. Sistem tidak membuat jurnal penyeimbang otomatis.
- Semua laporan hanya membaca data; hasilnya tidak disimpan ke tabel.
