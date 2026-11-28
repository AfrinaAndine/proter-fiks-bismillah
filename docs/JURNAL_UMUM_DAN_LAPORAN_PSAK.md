# Jurnal Umum dan Laporan Keuangan VOGILE

## 1. Lokasi Jurnal Umum

- Controller: `app/Http/Controllers/JournalController.php`
- Method: `index()`
- Route: `GET /journals`
- Nama route: `journals.index`
- View: `resources/views/journals/index.blade.php`
- Akses: `reports.financial.view`

Jurnal Umum adalah halaman baca (read-only). Tidak tersedia form input jurnal manual. Baris jurnal dibentuk oleh `JournalPostingService` dari transaksi yang sudah berstatus `verified`.

## 2. Ketentuan pembentukan jurnal

`JournalPostingService::assertVerifiedSource()` memeriksa status transaksi sumber sebelum membentuk pasangan debit dan kredit. Posting dipanggil dari `VerificationService` dalam transaksi database yang sama setelah status transaksi diubah menjadi `verified`. Jika posting gagal, perubahan status dan baris jurnal ikut dibatalkan.

Transaksi berstatus `pending` atau `rejected` tidak menghasilkan jurnal. Layanan juga memeriksa apakah pasangan jurnal sumber tersebut sudah pernah dibuat, agar jurnal tidak terduplikasi.

Cakupan posting:

- Pembelian: setelah diverifikasi Kepala Admin.
- Penjualan dan HPP FIFO: setelah diverifikasi Admin Penjualan.
- Retur pembelian: setelah diverifikasi Kepala Admin.
- Retur penjualan dan pembalikan HPP: setelah diverifikasi.
- Pembayaran utang: diajukan dan diverifikasi oleh role Kepala Admin melalui dua menu terpisah. Sesuai alur aplikasi yang diminta, akun Kepala Admin yang membuat pengajuan juga dapat memproses verifikasi; sistem tetap menyimpan `created_by` dan `reviewed_by` untuk jejak audit.
- Pembayaran piutang: setelah diverifikasi Admin Piutang.
- Beban operasional: setelah diverifikasi.

### Penetapan verifikator yang perlu dikonfirmasi

Untuk menghindari pembuat transaksi memverifikasi transaksi sendiri, implementasi saat ini menggunakan dua penetapan:

- Retur penjualan diinput Admin Penjualan dan diverifikasi Kepala Admin.
- Beban operasional diinput Kasir dan diverifikasi Owner.

Kedua penetapan tersebut merupakan keputusan implementasi sementara karena pihak pemeriksa untuk dua transaksi itu belum ditentukan secara eksplisit dalam matriks role yang diberikan. Konfirmasikan kepada dosen/perusahaan sebelum dianggap sebagai kebijakan final.

## 3. Buku Besar

- Route: `reports.general-ledger`
- Controller: `ReportController::generalLedger()`
- View: `resources/views/reports/general-ledger.blade.php`

Satu halaman menampilkan blok akun-akun COA yang memiliki saldo atau mutasi, sesuai format contoh. Setiap blok berisi nama akun, kode akun, periode, saldo awal, tanggal, keterangan, referensi, debit, kredit, saldo debit, dan saldo kredit berjalan. Pengguna dapat memfilter satu akun atau menampilkan semua akun.

## 4. Laporan Laba Rugi

- Route: `reports.income-statement`
- Controller: `ReportController::incomeStatement()`
- View: `resources/views/reports/income-statement.blade.php`

Urutan penyajian mengikuti template yang diberikan: pendapatan usaha, retur/potongan, penjualan bersih, HPP, laba bruto, beban operasional, laba operasi, pendapatan/beban nonoperasional, laba sebelum pajak, dan laba setelah pajak apabila jurnal pajak penghasilan tersedia.

VOGILE menggunakan sistem persediaan **perpetual FIFO**. Karena itu HPP diambil dari jurnal biaya layer FIFO yang dikonsumsi saat penjualan diverifikasi. Rumus periodik pada gambar (persediaan awal + pembelian + beban angkut - retur pembelian - persediaan akhir) tidak dihitung ulang sebagai HPP di laporan ini, untuk menghindari penghitungan biaya persediaan dua kali dalam sistem perpetual.

Beban ditampilkan menurut kategori dan kelompok akun pada COA. Sistem tidak mengarang pemisahan beban penjualan dan beban administrasi jika COA belum mengklasifikasikan akun-akun tersebut secara terpisah.

Laba setelah pajak hanya ditampilkan apabila terdapat akun beban pajak penghasilan di COA **dan** ada jurnal pajak yang tercatat pada periode laporan. Jika akun atau jurnal pajak belum tersedia, nilai yang ditampilkan adalah laba/rugi sebelum pajak. Sistem tidak memperkirakan pajak tanpa dasar transaksi dan kebijakan pajak.

## 5. Laporan Posisi Keuangan (Neraca)

- Route: `reports.balance-sheet`
- Controller: `ReportController::balanceSheet()`
- View: `resources/views/reports/balance-sheet.blade.php`

Saldo aset, kontra aset, liabilitas, ekuitas, dan kontra ekuitas dihitung dari jurnal sampai tanggal laporan berdasarkan kategori, kelompok, dan saldo normal akun di COA. Laba/rugi tahun berjalan dihitung dari awal tahun buku kalender sampai tanggal laporan dan dimasukkan dalam ekuitas sebagai hasil perhitungan.

Laporan memeriksa total aset dibandingkan total liabilitas dan ekuitas. Sistem tidak membuat jurnal penyeimbang otomatis.

Laporan juga membandingkan nilai sisa layer FIFO dengan saldo akun kontrol Persediaan pada Buku Besar. Jika terdapat selisih, halaman menampilkan peringatan rekonsiliasi.

**Saldo awal persediaan:** saldo awal yang dimasukkan pada Master Data Barang membentuk layer FIFO, tetapi akun lawan saldo awal belum ditentukan. Nilai tersebut harus didukung jurnal saldo awal yang disetujui agar akun Persediaan pada Buku Besar dapat direkonsiliasi. Sistem tidak memilih akun lawan saldo awal secara otomatis tanpa dasar akuntansi.

## 6. PSAK dan batas cakupan

Untuk periode 2026, acuan penyajian laporan keuangan umum yang digunakan dalam rancangan ini adalah PSAK 201 (sebelumnya bernomor PSAK 1; penomoran PSAK 201 berlaku sejak 1 Januari 2024). PSAK 118 akan menggantikan PSAK 201 dan berlaku efektif untuk periode tahunan yang dimulai pada atau setelah 1 Januari 2027. Penerapan dini tidak diasumsikan dalam VOGILE.

Template aplikasi mengikuti contoh yang diberikan sebagai laporan internal. Tiga laporan yang dibuat (Buku Besar, Laba Rugi, dan Posisi Keuangan) **belum merupakan satu set lengkap laporan keuangan bertujuan umum menurut PSAK 201**. Satu set lengkap juga mencakup laporan laba rugi dan penghasilan komprehensif lain, laporan perubahan ekuitas, laporan arus kas, catatan atas laporan keuangan, informasi komparatif, dan dalam keadaan tertentu laporan posisi keuangan awal periode komparatif.

Penghasilan komprehensif lain, laporan perubahan ekuitas, laporan arus kas, catatan, informasi komparatif, dan penghitungan pajak belum dicakup dalam tiga laporan ini. Untuk periode 2027 dan seterusnya, penyajian laba rugi perlu dievaluasi kembali sesuai PSAK 118.

Rujukan resmi Ikatan Akuntan Indonesia:

- PSAK 201 dan komponen laporan keuangan lengkap: https://web.iaiglobal.or.id/PSAK-Umum/7
- Pengesahan dan tanggal efektif PSAK 118: https://web.iaiglobal.or.id/Berita-IAI/detail/pengesahan_psak_118_penyajian_dan_pengungkapan_dalam_laporan_keuangan

## 7. Penyimpanan data

Semua laporan merupakan hasil query dari `journal_entries`, `chart_of_accounts`, layer FIFO, dan tabel transaksi sumber. Tidak dibuat tabel khusus untuk Jurnal Umum, Buku Besar, Laba Rugi, Neraca, atau Stock Card.
