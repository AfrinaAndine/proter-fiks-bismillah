
@php($verificationPage = ($viewMode ?? 'payments') === 'verification')

@extends('layouts.app', ['title' => $verificationPage ? 'Verif Hutang' : 'Pembayaran Hutang'])

@section('content')

<style>
    /* Semua judul kolom rata tengah */
    .payable-payment-table thead th {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Data tanggal rata tengah */
    .payable-payment-table tbody td.transaction-date-cell {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Data status rata tengah */
    .payable-payment-table tbody td.transaction-status-cell {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Kolom aksi rata tengah */
    .payable-payment-table tbody td.transaction-action-cell {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Kelompok tombol aksi */
    .payable-payment-table .transaction-action-group {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    /* Tombol Lihat Detail dan Periksa Detail */
    .payable-payment-table .transaction-action-group > a.button-outline {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        white-space: nowrap !important;
        word-break: normal !important;
        overflow-wrap: normal !important;
        background: #ffffff !important;
        color: #168b8b !important;
        border: 1px solid #168b8b !important;
        border-radius: 8px;
        padding: 10px 14px;
        min-width: 120px;
        text-align: center;
        text-decoration: none;
        font-weight: 600;
        line-height: 1.3;
        box-shadow: none !important;
    }

    /* Hover tombol detail */
    .payable-payment-table .transaction-action-group > a.button-outline:hover {
        background: #eaf7f7 !important;
        color: #117575 !important;
        border-color: #117575 !important;
    }

    /* Tombol Setuju dan Tolak tetap memiliki fungsi dan tampilannya */
    .payable-payment-table .verification-approve-form {
        margin: 0;
    }
</style>

<div class="toolbar">
    <div>
        <h1>{{ $verificationPage ? 'Verif Hutang' : 'Pembayaran Hutang' }}</h1>

        <p>
            {{ $verificationPage
                ? 'Periksa pengajuan pembayaran untuk setiap faktur pembelian sebelum disetujui atau ditolak.'
                : 'Input pembayaran utang yang ditujukan ke faktur pembelian kredit. Nomor pembayaran dibuat otomatis oleh sistem.' }}
        </p>
    </div>

    @if(! $verificationPage)
        @can('payable-payments.manage')
            <a class="button" href="{{ route('payable-payments.create') }}">
                Input Pembayaran Hutang
            </a>
        @endcan
    @endif
</div>

<section class="panel">

    <div class="table-responsive admin-transaction-wrap">

        <table class="admin-transaction-table payable-payment-table">

            <colgroup>
                <col style="width: 235px">
                <col style="width: 235px">
                <col style="width: 145px">
                <col style="width: 165px">
                <col style="width: 135px">
                <col style="width: 195px">
                <col style="width: 115px">
                <col style="width: 180px">
            </colgroup>

            <thead>
                <tr>
                    <th>No. Pembayaran</th>
                    <th>No. Faktur Pembelian</th>
                    <th>Supplier</th>
                    <th>Tanggal Pembayaran</th>
                    <th>Sumber Dana</th>
                    <th>Nominal Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($payments as $payment)
                    <tr>

                        <td class="transaction-number-cell">
                            <strong>{{ $payment->payment_number }}</strong>
                        </td>

                        <td class="transaction-number-cell">
                            {{ $payment->purchase_invoice_number }}
                        </td>

                        <td>
                            {{ $payment->purchase?->supplier?->name ?? '—' }}
                        </td>

                        <td class="transaction-date-cell">
                            {{ $payment->transaction_date->format('d/m/Y') }}
                        </td>

                        <td>
                            {{ $payment->payment_method === 'bank' ? 'Bank' : 'Kas' }}
                        </td>

                        <td>
                            Rp {{ number_format((float) $payment->total, 2, ',', '.') }}
                        </td>

                        <td class="transaction-status-cell">
                            <span class="badge">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>

                        <td class="transaction-action-cell">
                            <div class="transaction-action-group">

                                <a
                                    class="button button-outline"
                                    href="{{ route('payable-payments.show', [
                                        'payablePayment' => $payment,
                                        'from' => $verificationPage ? 'verification' : 'payments'
                                    ]) }}"
                                >
                                    {{ $verificationPage ? 'Periksa Detail' : 'Lihat Detail' }}
                                </a>

                                @if($verificationPage && $payment->status === 'pending' && auth()->user()->can('payable-payments.verify'))

                                    <form
                                        method="post"
                                        action="{{ route('payable-payments.verify', $payment) }}"
                                        class="verification-approve-form"
                                    >
                                        @csrf
                                        <button type="submit">Setuju</button>
                                    </form>

                                    <button
                                        type="button"
                                        class="danger verification-reject-trigger"
                                        data-open-reject-dialog
                                        data-reject-url="{{ route('payable-payments.reject', $payment) }}"
                                        data-reject-label="pembayaran hutang {{ $payment->payment_number }}"
                                    >
                                        Tolak
                                    </button>

                                @endif

                            </div>
                        </td>

                    </tr>

                @empty
                    <tr>
                        <td colspan="8" class="transaction-empty-cell">
                            {{ $verificationPage
                                ? 'Belum ada pengajuan pembayaran utang yang menunggu verifikasi.'
                                : 'Belum ada pembayaran utang yang diinput.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>

    </div>

    {{ $payments->links() }}

</section>

@if($verificationPage)
    @include('components.verification-reject-dialog')
@endif

@endsection
