
@extends('layouts.app', ['title' => auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage') ? 'Verifikasi Penjualan' : 'Penjualan'])

@section('content')

@php($verificationOnly = auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage'))

<style>
    .sales-index-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }

    /* Judul kolom rata tengah */
    .sales-index-table thead th {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Data tanggal rata tengah */
    .sales-index-table tbody .sales-date-cell {
        text-align: center !important;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Data status rata tengah */
    .sales-index-table tbody .sales-status-cell {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Kolom aksi */
    .sales-index-table tbody .sales-action-cell {
        text-align: center !important;
        vertical-align: middle;
        padding: 8px !important;
        overflow: hidden;
    }

    .sales-index-table .sales-action-wrap {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        min-width: 0;
    }

    /* Tombol Lihat Faktur */
    .sales-index-table .sales-action-cell .button-outline {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 100%;
        max-width: 125px;
        min-width: 0 !important;
        box-sizing: border-box;
        padding: 9px 6px !important;
        white-space: nowrap !important;
        word-break: normal !important;
        overflow-wrap: normal !important;
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #168b8b !important;
        border: 1px solid #168b8b !important;
        border-radius: 8px !important;
        text-align: center;
        text-decoration: none !important;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        box-shadow: none !important;
    }

    .sales-index-table .sales-action-cell .button-outline:hover {
        background: #eaf7f7 !important;
        color: #117575 !important;
        border-color: #117575 !important;
    }

    @media (max-width: 768px) {
        .sales-index-table {
            min-width: 850px;
        }
    }
</style>

<div class="toolbar">
    <div>
        <h1>{{ $verificationOnly ? 'Verifikasi Penjualan' : 'Penjualan' }}</h1>

        <p>
            {{ $verificationOnly
                ? 'Periksa detail faktur penjualan yang diajukan Sales sebelum melakukan verifikasi.'
                : 'Input dan pantau transaksi penjualan. Transaksi yang diajukan menunggu pemeriksaan Admin Penjualan.' }}
        </p>
    </div>

    @can('sales.manage')
        <a class="button" href="{{ route('sales.create') }}">
            Input Penjualan
        </a>
    @endcan
</div>

<section class="panel">
    <div class="table-responsive sales-dashboard-table-wrap">

        <table class="sales-index-table {{ $verificationOnly ? '' : 'sales-dashboard-table' }}">

            <colgroup>
                <col style="width: 14%">
                <col style="width: 21%">
                <col style="width: 17%">
                <col style="width: 12%">
                <col style="width: 14%">
                <col style="width: 11%">
                <col style="width: 11%">
            </colgroup>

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
                        <td>
                            <a href="{{ route('sales.show', $sale) }}">
                                {{ $sale->receipt_number ?? '—' }}
                            </a>
                        </td>

                        <td>{{ $sale->id }}</td>

                        <td>{{ $sale->customer->name }}</td>

                        <td class="sales-date-cell">
                            {{ $sale->transaction_date->format('d/m/Y') }}
                        </td>

                        <td>
                            Rp {{ number_format($sale->total, 0, ',', '.') }}
                        </td>

                        <td class="sales-status-cell">
                            <span class="badge">{{ $sale->status }}</span>
                        </td>

                        <td class="sales-action-cell">
                            <div class="sales-action-wrap">
                                <a
                                    class="button button-outline"
                                    href="{{ route('sales.show', $sale) }}"
                                >Lihat Faktur</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center;">
                            Belum ada penjualan.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

    {{ $sales->links() }}
</section>

@endsection
