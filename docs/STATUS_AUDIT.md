# Status Audit dan Catatan Pengembangan VOGILE

Tanggal pembaruan: 22 November 2026

## 1. Teknologi dan struktur

- Laravel 12, PHP 8.2+, MySQL/InnoDB.
- Blade, Livewire 3, Tailwind CSS, Alpine.js, Eloquent ORM.
- Spatie Laravel Permission, Form Request, Service Layer, dan Repository.

## 2. Autentikasi dan role

- Login menggunakan pilihan tujuh role pada halaman utama.
- Pilihan role hanya konteks tampilan; akses diperiksa berdasarkan role akun di database.
- Registrasi karyawan mencocokkan kode karyawan dan email dengan Master Data Karyawan aktif.
- Registrasi dan login tidak memerlukan verifikasi email.
- Owner membuat Master Data Karyawan dan menetapkan role.
- Akun Owner awal disiapkan melalui perintah `php artisan vogile:setup-owner`.
- Permission dibatasi di backend dan sidebar mengikuti permission.

## 3. Master data

- Karyawan: dikelola Owner.
- COA: dikelola Owner; kode COA dapat diubah oleh Owner dengan validasi unik dan referensi terkait harus mengikuti perubahan.
- Barang: dikelola Admin Pembelian; kode terlihat readonly setelah dibuat; kategori barang tersedia.
- Pelanggan: dikelola Sales; kode readonly setelah dibuat.
- Supplier: dikelola Admin Pembelian; kode readonly setelah dibuat.
- Master data menggunakan CRU tanpa fitur Delete.

## 4. Transaksi dan persetujuan

- Tidak ada modul Purchase Order. Pembelian dicatat langsung melalui transaksi Pembelian dengan memilih supplier dan detail barang.
- Semua transaksi mengikuti kebijakan Create-only: riwayat dan detail dapat dibaca, tetapi isi transaksi tidak memiliki fungsi Update atau Delete.
- Pembelian: Admin Pembelian menginput, Kepala Admin memverifikasi.
- Retur pembelian: Admin Pembelian menginput, Kepala Admin memverifikasi.
- Pembayaran utang: Admin Pembelian menginput, Kepala Admin memverifikasi.
- Penjualan: Sales menginput, Admin Penjualan memverifikasi.
- Pembayaran piutang: Sales menginput, Admin Piutang memverifikasi.
- Retur penjualan: Admin Penjualan menginput dan stok dipulihkan ke layer FIFO asal penjualan sesuai rancangan saat ini.
- Beban operasional: Kasir menginput. Pihak verifikator belum ditetapkan.
- Pembuat transaksi tidak boleh memverifikasi transaksi sendiri.

## 5. Persediaan dan FIFO per barang

- Setiap pembelian yang telah diverifikasi membentuk layer persediaan per barang.
- Biaya per unit layer dihitung dari subtotal detail yang dialokasikan dengan biaya angkut dan diskon pembelian secara proporsional.
- Penjualan terverifikasi mengonsumsi layer tertua berdasarkan tanggal penerimaan, lalu ID layer sebagai urutan pemecah jika tanggal sama.
- HPP dicatat pada detail penjualan berdasarkan layer yang dikonsumsi.
- Retur pembelian mengurangi kuantitas dari layer faktur pembelian asal, bukan dari pembelian lain.
- Retur penjualan mengembalikan kuantitas ke layer yang dahulu dikonsumsi oleh detail penjualan asal.
- Kartu stok dipilih per barang dan menampilkan mutasi kuantitas, nilai masuk/keluar, saldo, dan layer FIFO tersisa.
- Stok lama yang tidak memiliki layer FIFO tidak diberi biaya buatan. Saldo awal tersebut perlu direkonsiliasi dengan kuantitas dan biaya perolehan yang benar sebelum penjualan dapat disetujui.

## 6. Kode otomatis

- Penjualan `PJ-`, Pembelian `PM-`, Retur Penjualan `RJ-`, Retur Pembelian `RM-`, Pembayaran Utang `PH-`, Pembayaran Piutang `PP-`, Beban Operasional `BO-`, Pelanggan `PL-`, Supplier `VD-`, Barang `BR-`, Karyawan `KY-` (usulan).
- Format kode adalah prefix, tanda hubung, dan 20 digit nomor urut.
- Counter disimpan terpisah per jenis kode; tidak menggunakan `COUNT(*) + 1`.
- Kode COA mengikuti struktur COA perusahaan dan dapat diubah Owner.

## 7. Laporan dan fitur yang masih memerlukan keputusan/data

- Laporan pembelian, penjualan, retur, kartu stok FIFO, utang, piutang, dan indikasi anomali tersedia pada source.
- Deteksi anomali menggunakan IQR sebagai penyaringan statistik; bukan bukti kecurangan dan bukan model AI terintegrasi.
- Jurnal otomatis, buku besar final, laba rugi, dan neraca menggunakan pasangan akun yang ditetapkan pada `config/vogile_journal.php`; kode akun harus tersedia dan aktif di Master COA.
- OCR membutuhkan pemilihan provider dan kredensial API sebelum integrasi akhir.
- Kebijakan pajak dan perlakuan pajak belum ditetapkan; aplikasi tidak boleh mengarang tarif pajak.

## 8. Migrasi yang perlu dijalankan setelah backup

Migration terbaru menambahkan kategori barang, pencatatan konsumsi layer FIFO, dan membersihkan tabel/relasi Purchase Order lama. Sebelum menjalankan migration pada database aktif, buat backup database. Jalankan `php artisan migrate`, bukan `migrate:fresh`.

## 9. Status pemeriksaan

- PHP syntax lint pada folder `app`, `routes`, `database`, dan `tests` dilakukan kembali saat revisi ini; jumlah berkas yang lolos dicatat pada laporan pemeriksaan dalam paket.
- PHPUnit runtime dan migrasi MySQL harus diverifikasi di XAMPP/Laragon pengguna karena lingkungan pengembangan ini tidak memiliki driver PDO MySQL/SQLite.
- Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data.
