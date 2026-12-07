
@extends('layouts.app', ['title' => 'Informasi Utang'])

@section('content')

<style>
    /* =====================================
       HEADER TABEL RATA TENGAH
    ===================================== */
    #payables-report table thead th {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* =====================================
       DATA TANGGAL RATA TENGAH
    ===================================== */
    #payables-report table tbody td:nth-child(2) {
        text-align: center !important;
        vertical-align: middle !important;
    }
</style>

<div class="toolbar">
    <div>
        <h1>Informasi Utang</h1>
        <p>
            Saldo dihitung dari pembelian kredit terverifikasi,
            pembayaran utang terverifikasi, dan retur pembelian terverifikasi.
        </p>
    </div>
</div>

{{-- FILTER TANGGAL DAN SUPPLIER --}}
<form class="panel filter-form journal-filter" method="GET"
      action="{{ route('reports.payables') }}">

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
        Supplier
        <select name="supplier_code">
            <option value="">Semua Supplier</option>

            @foreach($suppliers as $supplier)
                <option
                    value="{{ $supplier->supplier_code }}"
                    @selected(($filters['supplier_code'] ?? '') === $supplier->supplier_code)
                >
                    {{ $supplier->name }}
                </option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>

        <a
            class="button button-outline"
            href="{{ route('reports.payables') }}"
        >
            Reset
        </a>
    </div>

</form>

{{-- TABEL INFORMASI UTANG --}}
<section class="panel" id="payables-report">

    <table>
        <thead>
            <tr>
                <th>Faktur</th>
                <th>Tanggal</th>
                <th>Total Pembelian</th>
                <th>Retur</th>
                <th>Dibayar</th>
                <th>Sisa Utang</th>
            </tr>
        </thead>

        <tbody>
            @forelse($purchases as $purchase)
                <tr>
                    <td>
                        {{ $purchase->invoice_number }}
                    </td>

                    <td>
                        {{ $purchase->transaction_date->format('d/m/Y') }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $purchase->total, 2, ',', '.') }}
                    </td>

                    <td>
                        Rp {{ number_format($purchase->return_total, 2, ',', '.') }}
                    </td>

                    <td>
                        Rp {{ number_format($purchase->paid_total, 2, ',', '.') }}
                    </td>

                    <td>
                        <strong>
                            Rp {{ number_format($purchase->outstanding, 2, ',', '.') }}
                        </strong>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        Belum ada pembelian kredit terverifikasi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</section>

@endsection
