
@extends('layouts.app', ['title' => auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage') ? 'Verifikasi Penjualan' : 'Penjualan'])

@section('content')
@php($verificationOnly = auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage'))

<div class="toolbar">
    <div>
        <h1>{{ $verificationOnly ? 'Verifikasi Penjualan' : 'Penjualan' }}</h1>
        <p>{{ $verificationOnly ? 'Periksa detail faktur penjualan yang diajukan Sales sebelum melakukan verifikasi.' : 'Input dan pantau transaksi penjualan. Transaksi yang diajukan menunggu pemeriksaan Admin Penjualan.' }}</p>
    </div>

    @can('sales.manage')
        <a class="button" href="{{ route('sales.create') }}">Input Penjualan</a>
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
                <col style="width: 10%">
                <col style="width: 12%">
            </colgroup>

            <thead>
                <tr>
                    <th>No. Faktur</th>
                    <th>ID Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="sales-action-heading">Aksi</th>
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

                        <td class="sales-action-cell {{ $verificationOnly ? '' : 'sales-dashboard-action-cell' }}">
                            <div class="sales-action-wrap">
                                <a class="button button-outline"
                                   href="{{ route('sales.show', $sale) }}">
                                    Lihat Faktur
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Belum ada penjualan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $sales->links() }}
</section>
@endsection
