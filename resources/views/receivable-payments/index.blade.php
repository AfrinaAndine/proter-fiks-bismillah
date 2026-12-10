
@php($verificationPage = ($viewMode ?? 'payments') === 'verification')

@extends('layouts.app', [
    'title' => $verificationPage ? 'Verif Piutang' : 'Pembayaran Piutang'
])

@section('content')

<style>
    /* Khusus tabel pembayaran dan verifikasi piutang */
    #receivable-payments-page table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Semua judul kolom rata tengah */
    #receivable-payments-page table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    /* Posisi vertikal seluruh isi tabel */
    #receivable-payments-page table tbody td {
        vertical-align: middle !important;
    }

    /* Tanggal, status, dan aksi rata tengah */
    #receivable-payments-page table tbody td:nth-child(4),
    #receivable-payments-page table tbody td:nth-child(6),
    #receivable-payments-page table tbody td:nth-child(7) {
        text-align: center !important;
    }

    /* Kolom tanggal tidak terpotong */
    #receivable-payments-page table tbody td:nth-child(4) {
        white-space: nowrap;
    }

    /* Badge status tetap di tengah */
    #receivable-payments-page table tbody td:nth-child(6) .badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
    }

    /* Tombol aksi lebih kecil dan rapi */
    #receivable-payments-page .payment-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: auto;
        min-width: 0;
        padding: 7px 12px;
        font-size: 12px;
        line-height: 1.4;
        white-space: nowrap;
        text-decoration: none;
    }

    /* Paksa konten aksi berada di tengah sel */
    #receivable-payments-page .payment-action-cell {
        text-align: center !important;
    }

    #receivable-payments-page .payment-action-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
    }

    /* Pesan ketika tabel kosong */
    #receivable-payments-page .payment-empty-row {
        text-align: center !important;
        padding: 24px;
    }
</style>

<div id="receivable-payments-page">

    <div class="toolbar">

        <div>
            <h1>
                {{ $verificationPage ? 'Verif Piutang' : 'Pembayaran Piutang' }}
            </h1>

            <p>
                {{ $verificationPage
                    ? 'Periksa pengajuan pembayaran piutang yang masih menunggu persetujuan. Buka detail untuk memeriksa faktur dan saldo sebelum menyetujui atau menolak.'
                    : 'Input dan riwayat pembayaran piutang berdasarkan faktur penjualan kredit. Nomor pembayaran dibuat otomatis oleh sistem.' }}
            </p>
        </div>

        @if(! $verificationPage)
            @can('receivable-payments.manage')
                <a
                    class="button"
                    href="{{ route('receivable-payments.create') }}"
                >
                    Input Pembayaran Piutang
                </a>
            @endcan
        @endif

    </div>

    <section class="panel">

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>No. Pembayaran</th>
                        <th>Penjualan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($payments as $payment)

                        <tr>

                            <!-- NOMOR PEMBAYARAN -->
                            <td>
                                <strong>
                                    {{ $payment->payment_number }}
                                </strong>
                            </td>

                            <!-- PENJUALAN -->
                            <td>
                                {{ $payment->sale_id }}
                            </td>

                            <!-- PELANGGAN -->
                            <td>
                                {{ $payment->sale?->customer?->name ?? '—' }}
                            </td>

                            <!-- TANGGAL -->
                            <td>
                                {{ $payment->transaction_date->format('d/m/Y') }}
                            </td>

                            <!-- NOMINAL -->
                            <td>
                                Rp {{ number_format((float) $payment->total, 2, ',', '.') }}
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="badge">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>

                            <!-- AKSI -->
                            <td class="payment-action-cell">

                                <div class="payment-action-wrapper">

                                    <a
                                        class="button button-outline payment-action-button"
                                        href="{{ route('receivable-payments.show', [
                                            'receivablePayment' => $payment,
                                            'from' => $verificationPage ? 'verification' : 'payments'
                                        ]) }}"
                                    >
                                        {{ $verificationPage
                                            ? 'Periksa Detail'
                                            : 'Lihat Detail' }}
                                    </a>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="payment-empty-row">
                                {{ $verificationPage
                                    ? 'Belum ada pembayaran piutang yang menunggu verifikasi.'
                                    : 'Belum ada pembayaran piutang yang diinput.' }}
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $payments->links() }}

    </section>

</div>

@endsection