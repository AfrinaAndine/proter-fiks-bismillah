
@extends('layouts.app', ['title' => auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage') ? 'Verifikasi Penjualan' : 'Penjualan'])

@section('content')

@php
    $verificationOnly = auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage');
@endphp

<style>
    /* ========================================
       HALAMAN PENJUALAN
    ======================================== */

    #sales-page .sales-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }

    /* Semua judul dan isi kolom rata tengah */
    #sales-page .sales-table th,
    #sales-page .sales-table td {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
        padding: 12px 10px;
    }

    /* Lebar kolom */
    #sales-page .sales-table th:nth-child(1),
    #sales-page .sales-table td:nth-child(1) {
        width: 13%;
    }

    #sales-page .sales-table th:nth-child(2),
    #sales-page .sales-table td:nth-child(2) {
        width: 20%;
    }

    #sales-page .sales-table th:nth-child(3),
    #sales-page .sales-table td:nth-child(3) {
        width: 13%;
    }

    #sales-page .sales-table th:nth-child(4),
    #sales-page .sales-table td:nth-child(4) {
        width: 11%;
    }

    #sales-page .sales-table th:nth-child(5),
    #sales-page .sales-table td:nth-child(5) {
        width: 11%;
    }

    #sales-page .sales-table th:nth-child(6),
    #sales-page .sales-table td:nth-child(6) {
        width: 10%;
    }

    #sales-page .sales-table th:nth-child(7),
    #sales-page .sales-table td:nth-child(7) {
        width: 22%;
    }

    /* ========================================
       KOLOM AKSI
    ======================================== */

    #sales-page .verification-cell {
        text-align: center !important;
        vertical-align: middle !important;
        padding: 10px 6px !important;
    }

    /*
       POSISI TOMBOL TEPAT DI TENGAH KOLOM.
       left: 50% memindahkan titik awal ke tengah kolom.
       translateX(-50%) menggeser kembali setengah lebar tombol.
    */
    #sales-page .verification-actions {
        position: relative !important;
        left: 50% !important;
        transform: translateX(-50%) !important;

        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;

        width: max-content !important;
        max-width: calc(100% - 4px) !important;

        gap: 6px !important;

        margin: 0 !important;
        padding: 0 !important;

        float: none !important;
        right: auto !important;
        text-align: center !important;
    }

    /* Semua tombol memiliki ukuran yang sama */
    #sales-page .verification-actions > a,
    #sales-page .verification-actions > button,
    #sales-page .verification-actions > form > button {
        box-sizing: border-box !important;

        width: 90px !important;
        min-width: 90px !important;
        max-width: 90px !important;

        height: 36px !important;
        min-height: 36px !important;
        max-height: 36px !important;

        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;

        margin: 0 !important;
        padding: 0 6px !important;

        float: none !important;
        position: static !important;
        transform: none !important;

        font-size: 12px !important;
        line-height: 1 !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    /* Form tombol Setuju */
    #sales-page .verification-actions > form {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;

        width: 90px !important;
        min-width: 90px !important;
        max-width: 90px !important;

        margin: 0 !important;
        padding: 0 !important;

        float: none !important;
    }

    /* ========================================
       TAMPILAN LAYAR KECIL
    ======================================== */

    @media (max-width: 1100px) {
        #sales-page .sales-table {
            min-width: 1100px;
        }
    }
</style>

<div id="sales-page">

    {{-- HEADER --}}
    <div class="toolbar">
        <div>
            <h1>
                {{ $verificationOnly ? 'Verifikasi Penjualan' : 'Penjualan' }}
            </h1>

            <p>
                {{ $verificationOnly
                    ? 'Periksa penjualan yang diajukan Sales. Setujui atau tolak setelah pemeriksaan.'
                    : 'Input dan pantau transaksi penjualan. Transaksi yang diajukan menunggu pemeriksaan Admin Penjualan.' }}
            </p>
        </div>

        @can('sales.manage')
            <a class="button" href="{{ route('sales.create') }}">
                Input Penjualan
            </a>
        @endcan
    </div>

    {{-- TABEL PENJUALAN --}}
    <section class="panel">

        <div class="table-responsive">

            <table class="sales-table">

                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>ID Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($sales as $sale)

                        <tr>

                            {{-- Nomor Faktur --}}
                            <td>
                                <a href="{{ route('sales.show', $sale) }}">
                                    {{ $sale->receipt_number ?? '—' }}
                                </a>
                            </td>

                            {{-- ID Transaksi --}}
                            <td>
                                {{ $sale->id }}
                            </td>

                            {{-- Nama Pelanggan --}}
                            <td>
                                {{ $sale->customer->name }}
                            </td>

                            {{-- Tanggal Transaksi --}}
                            <td>
                                {{ $sale->transaction_date->format('d/m/Y') }}
                            </td>

                            {{-- Total Penjualan --}}
                            <td>
                                Rp {{ number_format($sale->total, 0, ',', '.') }}
                            </td>

                            {{-- Status Penjualan --}}
                            <td>
                                <span class="badge">
                                    {{ $sale->status }}
                                </span>
                            </td>

                            {{-- Kolom Aksi --}}
                            <td class="verification-cell">

                                <div class="verification-actions">

                                    {{-- Tombol Lihat Faktur --}}
                                    <a
                                        class="button button-outline"
                                        href="{{ route('sales.show', $sale) }}"
                                    >
                                        Lihat Faktur
                                    </a>

                                    {{-- Tombol Setuju --}}
                                    @if($sale->status === 'pending' && auth()->user()->can('sales.verify'))

                                        <form
                                            method="POST"
                                            action="{{ route('sales.verify', $sale) }}"
                                            class="verification-approve-form"
                                        >
                                            @csrf

                                            <button type="submit">
                                                Setuju
                                            </button>
                                        </form>

                                        {{-- Tombol Tolak --}}
                                        <button
                                            type="button"
                                            class="danger verification-reject-trigger"
                                            data-open-reject-dialog
                                            data-reject-url="{{ route('sales.reject', $sale) }}"
                                            data-reject-label="penjualan ini"
                                        >
                                            Tolak
                                        </button>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                Belum ada penjualan.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        {{ $sales->links() }}

    </section>

</div>

{{-- DIALOG PENOLAKAN --}}
@include('components.verification-reject-dialog')

@endsection
