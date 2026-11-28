# Aturan Akses Master Data dan Transaksi VOGILE

## 1. Master Data: Create, Read, Update (CRU)

Master data yang memiliki fungsi CRU pada aplikasi:

| Master data | Hak pengelola | Identitas/kode tetap |
|---|---|---|
| Karyawan | Owner | `employee_code` (`KY-...`) |
| COA | Owner | `code` sesuai daftar COA perusahaan |
| Barang | Admin Pembelian; role tertentu hanya melihat | `code` (`BR-...`) |
| Pelanggan | Sales | `id` (`PL-...`) |
| Supplier | Admin Pembelian | `supplier_code` (`VD-...`) |

CRU berarti pengguna berwenang dapat membuat, membaca, dan memperbarui atribut master data. Tidak disediakan fungsi hapus. Untuk karyawan, penonaktifan digunakan agar hubungan akun dan riwayat transaksi tetap terjaga. Untuk akun COA, status dapat diubah menjadi nonaktif sesuai kebutuhan.

Kode/ID Barang, Pelanggan, Supplier, dan Karyawan tidak dapat diubah setelah record dibuat. Ketentuan ini diterapkan pada formulir, Form Request, dan event model. Kode ketiga master data tersebut dibuat otomatis.

**Pengecualian COA:** Owner dapat mengubah kode akun saat memperbarui master COA. Kode baru wajib unik. Jika kode telah digunakan pada jurnal atau beban operasional, referensi tersebut harus ikut diperbarui secara otomatis melalui foreign key `ON UPDATE CASCADE` dalam transaksi database yang sama. Perubahan kode COA tetap harus mengikuti daftar dan struktur akun yang disetujui perusahaan.

Data User dan Role dikelola melalui proses Master Data Karyawan: Owner menetapkan salah satu role sistem kepada karyawan; akun User dibuat saat karyawan melakukan registrasi yang cocok dengan data karyawan. Definisi tujuh role dan permission tetap menjadi konfigurasi sistem, bukan master role bebas yang dapat membuat permission baru dari UI.

## 2. Transaksi: Create-only

Modul transaksi:

- Pembelian
- Retur Pembelian
- Pembayaran Utang
- Penjualan
- Retur Penjualan
- Pembayaran Piutang
- Beban Operasional

Modul transaksi yang digunakan adalah pembelian langsung (tanpa Purchase Order), retur pembelian, pembayaran utang, penjualan, retur penjualan, pembayaran piutang, dan beban operasional. Isi transaksi tidak dapat diedit atau dihapus setelah dibuat. Tidak ada route `update` atau `destroy` untuk modul-modul tersebut.

Halaman daftar dan detail tetap tersedia sebagai fungsi baca untuk melihat riwayat, memantau status, membuat laporan, dan melakukan pemeriksaan. Aksi verifikasi/penolakan tetap tersedia sesuai permission karena merupakan proses persetujuan yang mengubah status transaksi, bukan sarana mengubah isi transaksi.

## 3. Pengujian

`VogileMasterTransactionAccessRulesTest` memeriksa:

1. Route master data menyediakan `index`, `create`, `store`, `edit`, dan `update`, tetapi tidak menyediakan `destroy`.
2. Route transaksi tidak menyediakan `update` atau `destroy`.
3. Kode Barang, Pelanggan, Supplier, dan Karyawan tidak dapat diubah melalui Eloquent model update.
4. Owner dapat mengubah kode COA dengan kode baru yang unik.
5. Referensi jurnal dan beban operasional mengikuti kode COA baru. Aturan jurnal berasal dari file konfigurasi PHP, bukan tabel database.
6. Perubahan kode COA ke kode yang sudah dipakai ditolak.

