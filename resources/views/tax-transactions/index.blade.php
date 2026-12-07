
@extends('layouts.app', ['title' => 'Transaksi Pajak'])

@php($rp = fn ($value) => 'Rp '.number_format((float) $value, 2, ',', '.'))

@section('content')

<style>
    /* Tombol tambah di sebelah kanan */
    .tax-index-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .tax-index-toolbar .tax-add-button {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        text-decoration: none;
    }

    /* Tabel transaksi pajak */
    .tax-transaction-table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Semua nama kolom rata tengah */
    .tax-transaction-table thead th {
        text-align: center !important;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Data tanggal rata tengah */
    .tax-transaction-table tbody td.tax-date-cell {
        text-align: center !important;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Data status rata tengah */
    .tax-transaction-table tbody td.tax-status-cell {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Kolom aksi rata tengah */
    .tax-transaction-table tbody td.tax-action-cell {
        text-align: center !important;
        vertical-align: middle;
        min-width: 150px;
    }

    /* Kelompok tombol aksi */
    .tax-transaction-table .tax-action-group {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Tombol outline */
    .tax-transaction-table .tax-action-group .tax-outline-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        background: #ffffff !important;
        color: #168b8b !important;
        border: 1px solid #168b8b !important;
        border-radius: 8px;
        padding: 9px 13px;
        font-weight: 600;
        line-height: 1.3;
        text-decoration: none;
        box-shadow: none !important;
        cursor: pointer;
    }

    .tax-transaction-table .tax-action-group .tax-outline-button:hover {
        background: #eaf7f7 !important;
        color: #117575 !important;
        border-color: #117575 !important;
    }

    .tax-transaction-table .tax-action-group form {
        margin: 0;
    }

    /* Keterangan jurnal */
    .tax-transaction-table .tax-journal-cell {
        min-width: 220px;
    }

    /* Keterangan transaksi */
    .tax-transaction-table .tax-description-cell {
        min-width: 180px;
    }

    /* Tampilan responsif */
    @media (max-width: 768px) {
        .tax-index-toolbar {
            align-items: flex-start;
        }
    }
</style>

{{-- Header Halaman --}}
<div class="toolbar tax-index-toolbar">
    <div>
        <h1>Transaksi Pajak (PPh 25 &amp; PPh 29)</h1>

        <p>
            PPh 25 dibayar tiap bulan sebagai angsuran; di akhir tahun
            beban PPh Badan dikurangi total PPh 25, dan sisanya disetor
            sebagai PPh 29. Semua dibayar dari Kas/Bank. Diinput Kepala
            Admin, dicatat ke jurnal umum setelah diverifikasi Owner,
            sehingga Laba Rugi menampilkan laba setelah pajak.
        </p>
    </div>

    @can('tax-transactions.manage')
        <a
            class="button tax-add-button"
            href="{{ route('tax-transactions.create') }}"
        >
            Tambah Transaksi Pajak
        </a>
    @endcan
</div>

{{-- Tabel Transaksi Pajak --}}
<section class="panel">

    <div class="table-responsive">

        <table class="tax-transaction-table">

            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Masa / Tahun</th>
                    <th>Laba Sebelum Pajak</th>
                    <th>Nominal</th>
                    <th>Jurnal</th>
                    <th>No. Bukti</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($transactions as $tax)

                    <tr>
                        {{-- Kode --}}
                        <td>
                            {{ $tax->id }}
                        </td>

                        {{-- Tanggal --}}
                        <td class="tax-date-cell">
                            {{ $tax->transaction_date->format('d/m/Y') }}
                        </td>

                        {{-- Jenis --}}
                        <td>
                            {{ $tax->typeLabel() }}
                        </td>

                        {{-- Masa / Tahun --}}
                        <td>
                            {{ $tax->tax_period }}
                        </td>

                        {{-- Laba Sebelum Pajak --}}
                        <td>
                            {{ $tax->profit_before_tax !== null
                                ? $rp($tax->profit_before_tax)
                                : '—' }}
                        </td>

                        {{-- Nominal --}}
                        <td>
                            {{ $rp($tax->amount) }}
                        </td>

                        {{-- Jurnal --}}
                        <td class="tax-journal-cell">
                            Dr {{ $tax->debitAccount?->name ?? $tax->debit_account_code }}

                            @if(! $tax->isPph25() && (float) $tax->prepaid_amount > 0)
                                <br>
                                Cr {{ $tax->prepaidAccount?->name ?? $tax->prepaid_account_code }}
                                {{ $rp($tax->prepaid_amount) }}
                            @endif

                            @if($tax->isPph25() || $tax->cashAmount() > 0)
                                <br>
                                Cr {{ $tax->creditAccount?->name ?? $tax->credit_account_code }}

                                @unless($tax->isPph25())
                                    {{ $rp($tax->cashAmount()) }} (PPh 29)
                                @endunless
                            @endif
                        </td>

                        {{-- Nomor Bukti --}}
                        <td>
                            {{ $tax->reference_number ?: '—' }}
                        </td>

                        {{-- Keterangan --}}
                        <td class="tax-description-cell">
                            {{ $tax->description ?: '—' }}

                            @if($tax->status === 'rejected' && $tax->rejection_reason)
                                <br>
                                <small class="error">
                                    Ditolak: {{ $tax->rejection_reason }}
                                </small>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td class="tax-status-cell">
                            <span class="badge">
                                {{ $tax->status }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        <td class="tax-action-cell">

                            @if($tax->status === 'pending' && auth()->user()->can('tax-transactions.verify'))

                                <div class="tax-action-group">

                                    <form
                                        method="post"
                                        action="{{ route('tax-transactions.verify', $tax) }}"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="tax-outline-button"
                                        >
                                            Verifikasi
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        class="tax-outline-button verification-reject-trigger"
                                        data-open-reject-dialog
                                        data-reject-url="{{ route('tax-transactions.reject', $tax) }}"
                                        data-reject-label="transaksi pajak {{ $tax->id }}"
                                    >
                                        Tolak
                                    </button>

                                </div>

                            @else
                                —
                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="11">
                            Belum ada transaksi pajak yang dicatat.
                        </td>
                    </tr>

                @endforelse
            </tbody>

        </table>

    </div>

    {{ $transactions->links() }}

</section>

@include('components.verification-reject-dialog')

@endsection
