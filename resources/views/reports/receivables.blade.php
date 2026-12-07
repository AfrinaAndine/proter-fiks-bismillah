
@extends('layouts.app', ['title' => 'Informasi Piutang'])

@section('content')

<style>
    /* =====================================
       HEADER TABEL RATA TENGAH
    ===================================== */
    #receivables-report table thead th {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* =====================================
       DATA TANGGAL RATA TENGAH
    ===================================== */
    #receivables-report table tbody td:nth-child(3) {
        text-align: center !important;
        vertical-align: middle !important;
    }
</style>

<div class="toolbar">
    <div>
        <h1>Informasi Piutang</h1>
        <p>
            Saldo dihitung dari penjualan kredit terverifikasi,
            pembayaran piutang terverifikasi, dan retur penjualan terverifikasi.
        </p>
    </div>
</div>

{{-- FILTER TANGGAL DAN PELANGGAN --}}
<form
    class="panel filter-form journal-filter"
    method="GET"
    action="{{ route('reports.receivables') }}"
>
    <label>
        Dari tanggal
        <input
            type="date"
            lang="id"
            name="from"
            value="{{ $filters['from'] ?? '' }}"
        >
    </label>

    <label>
        Sampai tanggal
        <input
            type="date"
            lang="id"
            name="to"
            value="{{ $filters['to'] ?? '' }}"
        >
    </label>

    <label>
        Pelanggan
        <select name="customer_id">
            <option value="">Semua Pelanggan</option>

            @foreach($customers as $customer)
                <option
                    value="{{ $customer->id }}"
                    @selected(($filters['customer_id'] ?? '') === $customer->id)
                >
                    {{ $customer->name }}
                </option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>

        <a
            class="button button-outline"
            href="{{ route('reports.receivables') }}"
        >
            Reset
        </a>
    </div>
</form>

{{-- TABEL INFORMASI PIUTANG --}}
<section class="panel" id="receivables-report">

    <table>
        <thead>
            <tr>
                <th>Penjualan</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Total Penjualan</th>
                <th>Retur</th>
                <th>Diterima</th>
                <th>Sisa Piutang</th>
            </tr>
        </thead>

        <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td>
                        {{ $sale->id }}
                    </td>

                    <td>
                        {{ $sale->customer?->name ?? '—' }}
                    </td>

                    <td>
                        {{ $sale->transaction_date->format('d/m/Y') }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $sale->total, 2, ',', '.') }}
                    </td>

                    <td>
                        Rp {{ number_format($sale->return_total, 2, ',', '.') }}
                    </td>

                    <td>
                        Rp {{ number_format($sale->received_total, 2, ',', '.') }}
                    </td>

                    <td>
                        <strong>
                            Rp {{ number_format($sale->outstanding, 2, ',', '.') }}
                        </strong>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        Belum ada penjualan kredit terverifikasi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</section>

@endsection
