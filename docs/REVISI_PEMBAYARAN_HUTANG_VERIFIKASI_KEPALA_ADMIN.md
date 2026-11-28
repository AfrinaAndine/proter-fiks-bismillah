# Revisi Verifikasi Pembayaran Hutang – Kepala Admin

## Perubahan

- Kepala Admin tetap memiliki dua menu terpisah: **Pembayaran Hutang** untuk input pengajuan dan **Verif Hutang** untuk memproses pengajuan.
- Nomor pembayaran tetap dibuat otomatis oleh `CodeGeneratorService`.
- Akun Kepala Admin yang menginput pengajuan pembayaran hutang dapat menyetujui atau menolak pengajuannya sendiri, sesuai alur yang diminta untuk modul ini.
- Sistem tetap menyimpan `created_by`, `reviewed_by`, `reviewed_at`, dan `rejection_reason` sebagai jejak audit. Jika orang yang sama melakukan input dan verifikasi, `created_by` dan `reviewed_by` akan berisi ID pengguna yang sama.
- Pembatasan verifikasi oleh pembuat transaksi tetap berlaku pada pembelian, penjualan, retur pembelian, retur penjualan, dan pembayaran piutang.
- Akses endpoint verifikasi pembayaran hutang tetap dibatasi oleh permission `payable-payments.verify`.

## Penerapan

Tidak ada migration database baru. Setelah mengganti source, jalankan:

```bash
php artisan optimize:clear
```

## Pengujian

Tes fitur `test_head_admin_can_submit_and_verify_payable_payment_using_bank` diperkuat untuk memastikan status berubah menjadi `verified`, `created_by` tetap tercatat, `reviewed_by` terisi dengan ID Kepala Admin yang sama, dan jurnal pembayaran tetap terbentuk seimbang.
