# Implementasi Laporan Keuangan VOGILE

## Fitur
1. **Buku Besar**: memilih akun COA dan periode; menampilkan saldo awal, mutasi debit/kredit, saldo berjalan, dan saldo akhir.
2. **Laporan Laba Rugi**: memilih periode; menghitung pendapatan usaha, kontra pendapatan, HPP, beban operasional, pendapatan/beban lain, dan laba/rugi bersih.
3. **Laporan Neraca**: memilih tanggal posisi; menampilkan aset, kontra aset, liabilitas, ekuitas, kontra ekuitas, dan laba/rugi tahun berjalan.

## Sumber data dan aturan query
- Semua saldo dihitung dari `journal_entries` dan `chart_of_accounts`.
- Tidak ada tabel khusus Buku Besar, Laba Rugi, Neraca, atau tabel laporan lainnya.
- Buku Besar menggunakan saldo normal pada COA: debit-normal = debit dikurangi kredit; kredit-normal = kredit dikurangi debit.
- Laba Rugi menggunakan kategori COA dan `account_group`:
  - `Pendapatan Usaha`
  - `Kontra Pendapatan`
  - `Beban Pokok Penjualan`
  - `Beban Operasional`
  - kelompok pendapatan/beban lainnya.
- Neraca menggunakan kategori `Aset`, `Kontra Aset`, `Liabilitas`, `Ekuitas`, dan `Kontra Ekuitas`.
- Laba tahun berjalan dihitung melalui query dari 1 Januari sampai tanggal laporan dan ditampilkan sebagai komponen ekuitas. Ini mengasumsikan tahun buku kalender dan saldo awal/jurnal penutupan tahun sebelumnya sudah dicatat jika diperlukan.
- Neraca menampilkan selisih jika tidak seimbang. Sistem tidak membuat jurnal penyeimbang otomatis.

## Hak akses
Ketiga laporan menggunakan permission `reports.financial.view`, yang pada konfigurasi role saat ini diberikan kepada Owner.

## Pengujian yang ditambahkan
- Perhitungan saldo awal dan saldo berjalan Buku Besar.
- Perhitungan laba/rugi bersih dari akun COA.
- Persamaan Neraca dan laba tahun berjalan.
- Ketiga laporan hanya membaca data dan tidak menulis hasil ke database.

Tidak ada migration baru dan tidak ada perubahan struktur database untuk tiga laporan ini.
