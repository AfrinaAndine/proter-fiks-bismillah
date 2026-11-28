# VOGILE --- Product Requirements Document (PRD) dan Prompt Pengembangan

## 1. Peran dan Tanggung Jawab

Bertindaklah sebagai **Principal Full-Stack Laravel Architect, Senior
UI/UX Engineer, Database Designer, dan Software Quality Engineer**.
Tugas utama adalah mengembangkan aplikasi **VOGILE**, yaitu aplikasi
enterprise-lite untuk mendukung kegiatan operasional dan pencatatan
akuntansi pada **PT Inti Sukses Sumatera**.

Gunakan dokumen dan rancangan yang diberikan pengguna sebagai sumber
utama: - ERD sebagai acuan rancangan basis data. - Class Diagram sebagai
acuan kelas, model, layanan, repositori, atribut, dan metode. - Use Case
Diagram sebagai acuan aktor, hak akses, dan interaksi pengguna. - IPO
(Input, Process, Output) sebagai acuan aliran data dan cakupan proses
aplikasi. - Referensi antarmuka yang diberikan sebagai acuan tampilan.

Jangan mengubah kebutuhan bisnis berdasarkan asumsi pribadi. Jika
terdapat ketidaksesuaian antar dokumen, catat dan jelaskan terlebih
dahulu sebelum memutuskan implementasi.

## 2. Batasan Teknologi

Gunakan teknologi berikut:

  -----------------------------------------------------------------------
  Bagian                              Teknologi
  ----------------------------------- -----------------------------------
  Bahasa pemrograman                  PHP 8.2 atau lebih baru

  Framework backend                   Laravel 12.x

  Basis data                          MySQL 8.0, InnoDB

  Antarmuka                           Laravel Blade

  Komponen interaktif                 Livewire 3

  Interaksi frontend                  Alpine.js

  CSS                                 Tailwind CSS

  ORM                                 Eloquent ORM

  Hak akses                           Spatie Laravel Permission

  Grafik dashboard                    Chart.js

  Ekspor data                         Maatwebsite Laravel Excel

  Arsitektur                          MVC dengan Service Layer dan
                                      Repository Pattern bila diperlukan

  Validasi                            Laravel Form Request Validation

  Lingkungan lokal                    Laragon atau XAMPP

  Fitur AI                            OCR dan deteksi anomali dengan
                                      penyedia yang dapat dikonfigurasi
  -----------------------------------------------------------------------

Ketentuan: 1. Gunakan Laravel **12.x**, bukan Laravel 11. 2. Jangan
mengganti teknologi utama tanpa persetujuan pengguna. 3. Jangan
mengasumsikan penyedia OCR atau AI tertentu. Buat integrasi yang dapat
dikonfigurasi dan jelaskan kebutuhan kredensial/API jika diperlukan. 4.
Pastikan seluruh paket yang digunakan kompatibel dengan Laravel 12. 5.
Aplikasi harus dapat dijalankan pada lingkungan pengembangan lokal
Windows dan disiapkan agar dapat dipindahkan ke layanan hosting yang
mendukung kebutuhan Laravel.

## 3. Tujuan dan Cakupan Aplikasi

VOGILE digunakan untuk mengelola transaksi operasional dan mendukung
penyajian informasi akuntansi perusahaan. Cakupan utama meliputi:

### 3.1 Master Data

-   Data pengguna.
-   Data peran dan hak akses.
-   Data akun atau Chart of Accounts (COA).
-   Data barang.
-   Data pelanggan.
-   Data supplier.
-   Data karyawan yang dikelola Owner.

### 3.2 Transaksi Pembelian

-   Pencatatan pembelian.
-   Detail pembelian.
-   Retur pembelian.
-   Pembayaran utang.
-   Pemeriksaan atau verifikasi transaksi pembelian, retur pembelian,
    dan pembayaran utang.

### 3.3 Transaksi Penjualan

-   Pencatatan penjualan.
-   Detail penjualan.
-   Retur penjualan.
-   Pencatatan dan penerimaan pembayaran piutang.
-   Verifikasi transaksi penjualan.
-   Pencetakan faktur penjualan dan bukti retur penjualan.

### 3.4 Beban Operasional

-   Pencatatan beban operasional.
-   Penyimpanan informasi transaksi beban.
-   Penyajian laporan beban operasional sesuai data yang tercatat.

### 3.5 Akuntansi dan Laporan

-   Jurnal umum.
-   Buku besar.
-   Laporan laba rugi.
-   Laporan posisi keuangan atau neraca.
-   Kartu stok.
-   Laporan pembelian.
-   Laporan retur pembelian.
-   Laporan penjualan.
-   Laporan retur penjualan.
-   Informasi utang.
-   Informasi piutang.

### 3.6 OCR Bukti Transaksi

-   Pengguna mengunggah bukti transaksi.
-   Sistem memproses gambar atau dokumen menggunakan layanan OCR.
-   Sistem menampilkan hasil ekstraksi.
-   Pengguna memeriksa dan memperbaiki hasil ekstraksi.
-   Data hanya disimpan sebagai transaksi setelah pengguna memberikan
    konfirmasi.

Hasil OCR tidak boleh langsung disimpan sebagai transaksi tanpa
pemeriksaan dan konfirmasi pengguna.

### 3.7 Deteksi Anomali Transaksi Berbantuan AI

-   Sistem menganalisis data transaksi untuk menemukan pola atau nilai
    yang tidak biasa.
-   Sistem menampilkan transaksi yang perlu diperiksa beserta alasan
    atau indikatornya.
-   Hasil AI bersifat rekomendasi pemeriksaan, bukan bukti pasti
    terjadinya kecurangan.
-   Keputusan akhir tetap berada pada pengguna yang berwenang, khususnya
    Owner.

## 4. Aktor dan Hak Akses

Gunakan tujuh role berikut. Hak akses backend wajib mengikuti permission yang diberikan kepada masing-masing role.

### 4.1 Admin Pembelian

- Mengelola master supplier dan barang.
- Menginput transaksi pembelian langsung tanpa Purchase Order.
- Menginput retur pembelian.
- Menginput pembayaran utang.
- Melihat stock card dan laporan pembelian.

### 4.2 Admin Piutang

- Memverifikasi pembayaran piutang yang diinput oleh Sales.

### 4.3 Owner

- Mengelola master COA.
- Mengelola Master Data Karyawan dan menetapkan salah satu dari tujuh role sistem.
- Melihat laporan laba rugi, neraca, pembelian, penjualan, dan stock card.
- Melihat hasil deteksi anomali untuk ditinjau.

### 4.4 Sales

- Melihat master barang.
- Mengelola master pelanggan.
- Menginput transaksi penjualan, informasi piutang, dan pembayaran piutang.
- Menggunakan OCR untuk membaca bukti transaksi; hasil ekstraksi harus diperiksa sebelum disimpan.
- Melihat stock card dan laporan penjualan.

### 4.5 Admin Penjualan

- Melihat master barang.
- Mengelola retur penjualan.
- Memverifikasi transaksi penjualan yang diinput Sales.
- Melihat stock card dan laporan penjualan.

### 4.6 Kasir

- Menginput beban operasional.

### 4.7 Kepala Admin

- Memverifikasi transaksi pembelian.
- Memverifikasi retur pembelian.
- Memverifikasi pembayaran utang.

Pastikan setiap role hanya dapat mengakses fungsi yang menjadi kewenangannya. Menu yang disembunyikan di antarmuka tetap harus dilindungi melalui middleware, policy, atau pemeriksaan permission di backend.

## 5. Kebutuhan IPO

Gunakan IPO sebagai acuan keterkaitan masukan, proses, dan keluaran
aplikasi.

### 5.1 Input

-   Transaksi pembelian.
-   Retur pembelian.
-   Data persediaan.
-   Pembayaran utang.
-   Transaksi penjualan.
-   Retur penjualan.
-   Pembayaran piutang.
-   Beban operasional.
-   Master data COA.
-   Master data barang.
-   Master data pelanggan.
-   Master data supplier.
-   Master Data Karyawan dan penetapan role.
-   Data pengguna dan peran.
-   Bukti transaksi yang diunggah untuk OCR.

### 5.2 Process

-   Pencatatan persediaan per barang menggunakan FIFO.
-   Pembelian terverifikasi membentuk layer biaya persediaan.
-   Penjualan terverifikasi mengonsumsi layer FIFO tertua yang masih tersedia.
-   Retur pembelian mengurangi layer dari faktur pembelian asal.
-   Retur penjualan mengembalikan barang ke layer asal penjualan.
-   Pencatatan pembelian langsung.
-   Pencatatan retur pembelian.
-   Pencatatan pembayaran utang.
-   Pencatatan penjualan.
-   Pencatatan retur penjualan.
-   Pencatatan pembayaran piutang.
-   Pencatatan beban operasional.
-   Pembentukan jurnal umum.
-   Pemindahbukuan ke buku besar.
-   Perhitungan laporan laba rugi.
-   Perhitungan laporan posisi keuangan.
-   Pemrosesan OCR.
-   Deteksi anomali transaksi.
-   Verifikasi transaksi.

### 5.3 Output

-   Laporan laba rugi.
-   Laporan posisi keuangan atau neraca.
-   Kartu stok.
-   Laporan penjualan.
-   Laporan pembelian.
-   Laporan retur pembelian.
-   Laporan retur penjualan.
-   Jurnal umum.
-   Buku besar.
-   Informasi utang.
-   Informasi piutang.
-   Hasil ekstraksi OCR.
-   Hasil deteksi anomali transaksi.

Setiap keluaran harus berasal dari data yang tersimpan dan proses yang
dapat ditelusuri. Jangan membuat angka contoh seolah-olah merupakan data
perusahaan.

## 6. Ketentuan Rancangan Basis Data

1.  Jadikan ERD yang diberikan sebagai acuan utama struktur basis data.
2.  Periksa setiap entitas, atribut, primary key, foreign key, relasi,
    dan kardinalitas sebelum membuat migration.
3.  Jangan menambahkan tabel, kolom, relasi, atau atribut yang tidak
    didukung oleh dokumen tanpa mencatat alasan dan meminta persetujuan
    bila perubahan memengaruhi rancangan.
4.  Bedakan kelas pada Class Diagram dengan tabel basis data. Kelas
    layanan dan repositori tidak otomatis menjadi tabel.
5.  Komponen seperti `Layanan_Pembelian`, `Layanan_Penjualan`,
    `Layanan_BayarHutang`, `Repositori_Pembelian`,
    `Repositori_Penjualan`, dan `Repositori_BayarHutang` diperlakukan
    sebagai komponen aplikasi sesuai rancangan kelas, bukan otomatis
    sebagai tabel.
6.  Buku besar merupakan proses atau keluaran yang dapat dibentuk dari
    jurnal umum. Jangan membuat tabel buku besar tersendiri kecuali ERD
    atau keputusan desain yang disetujui memang mensyaratkannya.
7.  Pembelian dicatat langsung tanpa modul Purchase Order. Formulir pembelian
    harus memilih supplier dan mencatat detail barang yang dibeli.
8.  Kartu stok menggunakan metode FIFO secara terpisah untuk setiap barang.
    Pembelian terverifikasi membentuk layer biaya; penjualan terverifikasi
    mengonsumsi layer tertua yang masih tersedia. Retur penjualan mengembalikan
    kuantitas ke layer asal penjualan, sedangkan retur pembelian mengurangi
    layer dari faktur pembelian asal.
9.  Gunakan tipe data yang sesuai, constraint, indeks, dan foreign key
    untuk menjaga integritas data.
10. Gunakan transaksi basis data (`DB::transaction`) untuk proses yang
    melibatkan beberapa perubahan data yang harus berhasil atau gagal
    secara bersamaan.
11. Pastikan relasi dan penghapusan data tidak menyebabkan hilangnya
    riwayat transaksi yang masih diperlukan.

## 7. Aturan Logika Bisnis dan Akuntansi

1.  Setiap transaksi yang telah disetujui harus diproses sesuai alur
    verifikasi yang berlaku.
2.  Transaksi yang masih menunggu verifikasi tidak boleh diperlakukan
    sebagai transaksi yang telah disetujui.
3.  Pembentukan jurnal harus mengikuti jenis transaksi dan akun COA yang
    relevan.
4.  Total debit dan kredit pada setiap jurnal harus sama.
5.  Sistem harus mencegah pembentukan jurnal ganda ketika transaksi
    diperiksa ulang, diperbarui, atau diproses kembali.
6.  Perubahan atau pembatalan transaksi harus mempertahankan konsistensi
    jurnal dan riwayat transaksi.
7.  Pergerakan persediaan harus konsisten dengan pembelian, penjualan,
    retur pembelian, dan retur penjualan.
8.  Kartu stok menerapkan metode FIFO secara terpisah untuk setiap barang.
    Pembelian terverifikasi membentuk layer biaya, penjualan terverifikasi
    mengonsumsi layer yang paling awal diterima, retur pembelian mengurangi
    layer dari faktur asal, dan retur penjualan mengembalikan barang ke
    layer yang dahulu dikonsumsi oleh transaksi penjualan asal.
9.  Perhitungan saldo kuantitas dan nilai persediaan harus dapat ditelusuri
    melalui kartu stok per barang.
10. Pembayaran utang harus mengurangi saldo utang sesuai nilai
    pembayaran yang tercatat.
11. Pembayaran piutang harus mengurangi saldo piutang sesuai nilai
    pembayaran yang tercatat.
12. Laporan laba rugi dan laporan posisi keuangan harus dihitung dari
    data akuntansi yang relevan, bukan angka statis.
13. Jangan mengarang tarif pajak, rumus,
    atau kebijakan akuntansi perusahaan yang belum ditentukan pengguna.
    FIFO per barang adalah metode persediaan yang telah ditetapkan.
14. Jangan menganggap transaksi yang belum diverifikasi sebagai
    transaksi final dalam laporan.
15. Gunakan pembulatan dan format mata uang secara konsisten.

## 8. Aturan Implementasi Kode

1.  Terapkan pola MVC Laravel dengan pemisahan tanggung jawab yang
    jelas.
2.  Gunakan Controller untuk menerima permintaan dan mengatur alur,
    bukan menumpuk seluruh logika bisnis.
3.  Tempatkan logika bisnis yang kompleks pada Service Layer.
4.  Gunakan Repository Pattern jika memang diperlukan untuk memisahkan
    akses data dan sesuai dengan Class Diagram.
5.  Gunakan Form Request untuk validasi input.
6.  Gunakan Eloquent ORM dan relasi model secara tepat.
7.  Terapkan middleware dan Spatie Laravel Permission untuk pengamanan
    hak akses.
8.  Gunakan CSRF protection, validasi server-side, pembatasan tipe dan
    ukuran file unggahan, serta sanitasi keluaran yang diperlukan.
9.  Jangan menaruh kredensial API, kata sandi, atau informasi rahasia di
    dalam kode sumber. Gunakan file `.env`.
10. Sediakan penanganan kesalahan dan pesan validasi yang mudah
    dipahami.
11. Gunakan penamaan tabel, model, controller, route, dan variabel
    secara konsisten.
12. Hindari kode duplikat dan fungsi yang tidak diperlukan.
13. Jangan membuat tombol atau menu yang hanya menjadi hiasan. Setiap
    fungsi yang ditampilkan harus bekerja sesuai kebutuhan.
14. Jangan menghapus atau mengubah bagian yang sudah berjalan tanpa
    memeriksa dampaknya.
15. Sebelum mengubah file, periksa struktur proyek dan kode yang sudah
    tersedia.
16. Jangan menimpa file konfigurasi atau data pengguna tanpa
    persetujuan.
17. Gunakan migration, seeder, dan factory secara terpisah sesuai
    fungsinya.
18. Data seeder harus diberi label sebagai data simulasi dan tidak boleh
    dinyatakan sebagai data aktual perusahaan.

## 9. Ketentuan Fitur OCR dan AI

### 9.1 OCR

-   Sediakan antarmuka untuk mengunggah bukti transaksi.
-   Validasi format dan ukuran file.
-   Simpan file dengan mekanisme penyimpanan yang aman.
-   Kirim dokumen ke layanan OCR melalui lapisan integrasi yang
    terpisah.
-   Tampilkan hasil ekstraksi agar dapat diperiksa pengguna.
-   Izinkan pengguna memperbaiki hasil ekstraksi.
-   Simpan transaksi hanya setelah pengguna mengonfirmasi.
-   Tampilkan pesan yang jelas apabila proses OCR gagal atau hasilnya
    tidak lengkap.

### 9.2 Deteksi Anomali

-   Gunakan data transaksi yang tersedia dan dapat diakses secara sah.
-   Tampilkan indikator, alasan, dan transaksi yang perlu diperiksa.
-   Jangan menyatakan seseorang melakukan kecurangan hanya berdasarkan
    hasil AI.
-   Jangan mengubah atau membatalkan transaksi secara otomatis
    berdasarkan hasil analisis AI.
-   Catat hasil analisis dan waktu proses jika diperlukan oleh rancangan
    sistem.

## 10. Antarmuka dan Design System

Buat antarmuka modern, minimalis, profesional, dan sesuai aplikasi
enterprise. Gunakan referensi dashboard dan rancangan visual yang
diberikan pengguna.

### 10.1 Palet Warna

  Nama     Kode
  -------- -----------
  Navy     `#172B4D`
  Teal     `#168C8C`
  Canvas   `#F3F5F8`
  White    `#FFFFFF`

### 10.2 Pedoman Tampilan

-   Sidebar utama menggunakan warna Navy.
-   Teal digunakan sebagai warna aksen untuk tindakan utama dan elemen
    penting.
-   Latar konten menggunakan Canvas.
-   Gunakan kartu informasi dengan hierarki visual yang jelas.
-   Tampilkan tabel dengan judul kolom yang mudah dipahami, jarak yang
    cukup, dan aksi yang konsisten.
-   Formulir harus memiliki label, validasi, dan pesan kesalahan yang
    jelas.
-   Dashboard harus menampilkan informasi sesuai peran pengguna.
-   Pastikan tampilan responsif pada ukuran layar desktop dan perangkat
    yang lebih kecil.
-   Gunakan ikon yang konsisten dan hindari elemen dekoratif berlebihan.
-   Ikuti referensi antarmuka yang diberikan, bukan membuat desain yang
    berbeda tanpa alasan.

## 11. Dashboard dan Laporan

1.  Data dashboard harus berasal dari basis data, bukan angka statis.
2.  Tampilkan ringkasan transaksi pembelian, penjualan, retur,
    persediaan, dan transaksi yang menunggu verifikasi sesuai hak akses.
3.  Gunakan Chart.js untuk visualisasi yang memang membantu pembacaan
    data.
4.  Sediakan filter periode bila sesuai dengan kebutuhan laporan.
5.  Pastikan nilai pada kartu ringkasan, grafik, dan laporan menggunakan
    sumber perhitungan yang konsisten.
6.  Laporan harus dapat ditelusuri ke transaksi sumber.
7.  Sediakan ekspor data menggunakan Maatwebsite Laravel Excel apabila
    sesuai kebutuhan.
8.  Terapkan pembatasan akses pada laporan berdasarkan peran.

## 12. Pengujian dan Kriteria Penerimaan

Lakukan pengujian pada setiap modul sebelum melanjutkan ke modul
berikutnya.

Pengujian sekurang-kurangnya mencakup: - Login, logout, dan hak akses. -
Pengelolaan master data. - Pembelian langsung dan retur pembelian. -
Pembayaran utang. - Penjualan dan retur penjualan. - Pembayaran
piutang. - Beban operasional. - Verifikasi transaksi. - Pembentukan
jurnal umum. - Buku besar. - Laporan laba rugi. - Laporan posisi
keuangan. - Kartu stok. - OCR dan konfirmasi hasil ekstraksi. - Deteksi
anomali. - Ekspor laporan.

Pastikan: - Validasi menolak input yang tidak sesuai. - Pengguna tidak
dapat mengakses fungsi di luar kewenangannya. - Jurnal seimbang. - Tidak
ada jurnal ganda. - Saldo utang, piutang, dan persediaan konsisten. -
Transaksi yang belum disetujui tidak masuk sebagai transaksi final. -
Kegagalan proses tidak meninggalkan data setengah tersimpan. - Hasil OCR
tidak tersimpan sebagai transaksi tanpa konfirmasi.

## 13. Rencana Pelaksanaan Pengembangan

Kerjakan pengembangan secara bertahap dan berurutan. Jangan melompat ke
tahap berikutnya sebelum tahap sebelumnya diperiksa.

### Tahap 1 --- Database, Models, dan Seeders

-   Periksa struktur proyek.
-   Pelajari ERD dan Class Diagram.
-   Cocokkan entitas, atribut, dan relasi.
-   Identifikasi ketidaksesuaian dokumen.
-   Buat migration berdasarkan rancangan yang telah disepakati.
-   Buat model dan relasi Eloquent.
-   Buat seeder untuk kebutuhan awal dan data simulasi.
-   Jalankan migration dan pemeriksaan integritas basis data.

### Tahap 2 --- Backend, Controller, Service, dan Logika Bisnis

-   Buat autentikasi dan pengaturan hak akses.
-   Buat route dan controller.
-   Buat Form Request untuk validasi.
-   Implementasikan service dan repository sesuai kebutuhan.
-   Implementasikan master data.
-   Implementasikan pembelian langsung tanpa Purchase Order, retur pembelian,
    dan pembayaran utang.
-   Implementasikan penjualan, retur penjualan, dan pembayaran piutang.
-   Implementasikan beban operasional.
-   Implementasikan verifikasi transaksi.
-   Implementasikan pembentukan jurnal dan laporan akuntansi.
-   Implementasikan integrasi OCR dan deteksi anomali secara terpisah.

### Tahap 3 --- Frontend, Blade, Livewire, dan Design System

-   Buat layout utama dan navigasi.
-   Terapkan palet warna VOGILE.
-   Buat dashboard berdasarkan peran.
-   Buat halaman master data.
-   Buat formulir dan tabel transaksi.
-   Buat halaman verifikasi.
-   Buat halaman jurnal dan laporan.
-   Buat antarmuka unggah dan pemeriksaan OCR.
-   Buat tampilan hasil deteksi anomali.
-   Pastikan tampilan responsif dan konsisten.

### Tahap 4 --- Integrasi, Pengujian, dan Finalisasi

-   Integrasikan seluruh modul.
-   Periksa alur data antarmodul.
-   Uji hak akses setiap aktor.
-   Uji jurnal dan perhitungan laporan.
-   Uji konsistensi persediaan, utang, dan piutang.
-   Uji OCR dan deteksi anomali.
-   Perbaiki kesalahan yang ditemukan.
-   Siapkan konfigurasi untuk lingkungan hosting.
-   Buat dokumentasi instalasi, konfigurasi, dan penggunaan aplikasi.

## 14. Cara Kerja dan Aturan Komunikasi

1.  Mulai dengan memeriksa isi folder proyek dan dokumen rancangan yang
    tersedia.
2.  Sebelum menulis kode, sampaikan ringkasan struktur proyek dan
    rencana file yang akan dibuat atau diubah.
3.  Jika ada konflik antara ERD, Class Diagram, Use Case Diagram, dan
    IPO, tampilkan daftar konflik dan minta keputusan pengguna. Jangan
    diam-diam memilih salah satu.
4.  Kerjakan dalam bagian kecil yang dapat diperiksa.
5.  Setelah menyelesaikan satu bagian, jalankan pemeriksaan atau
    pengujian yang relevan dan laporkan hasilnya.
6.  Jelaskan perintah terminal yang perlu dijalankan dan tujuan perintah
    tersebut.
7.  Jangan mengklaim fitur sudah selesai apabila belum diimplementasikan
    dan diuji.
8.  Jangan mengarang data perusahaan, nominal transaksi, tarif, akun
    COA, atau kebijakan bisnis.
9.  Jika informasi belum tersedia, tuliskan bahwa informasi tersebut
    belum tersedia dan tanyakan hanya jika diperlukan untuk melanjutkan.
10. Prioritaskan keamanan data dan jangan menjalankan tindakan
    destruktif seperti menghapus basis data, menghapus folder, atau
    menimpa file penting tanpa persetujuan pengguna.

## 15. Instruksi Awal untuk Codex

Mulailah dengan: 1. Membaca seluruh dokumen rancangan yang tersedia di
folder proyek. 2. Memeriksa struktur folder dan status proyek Laravel.
3. Memastikan versi PHP, Composer, Laravel, dan koneksi MySQL. 4.
Membandingkan ERD, Class Diagram, Use Case Diagram, dan IPO. 5. Menyusun
daftar kebutuhan yang sudah jelas, kebutuhan yang belum tersedia, dan
konflik antardokumen. 6. Menyampaikan rencana implementasi Tahap 1
sebelum membuat atau mengubah file.

**Jangan langsung membangun seluruh aplikasi sekaligus.** Tunggu
persetujuan pengguna atas hasil pemeriksaan dan rencana awal, kemudian
lanjutkan pengembangan secara bertahap.
