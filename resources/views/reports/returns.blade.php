
@extends('layouts.app', ['title' => 'Laporan Retur'])

@section('content')

<style>
    /* =====================================
       FORM FILTER - DUA KOLOM
    ===================================== */
    #returns-filter {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        align-items: end;
    }

    #returns-filter .filter-actions {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* =====================================
       HEADER SEMUA TABEL RATA TENGAH
    ===================================== */
    #returns-report-purchase table thead th,
    #returns-report-sale table thead th {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* =====================================
       DATA TANGGAL RETUR PEMBELIAN
       Kolom ke-3
    ===================================== */
    #returns-report-purchase table tbody td:nth-child(3) {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* =====================================
       DATA TANGGAL RETUR PENJUALAN
       Kolom ke-4
    ===================================== */
    #returns-report-sale table tbody td:nth-child(4) {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* =====================================
       RESPONSIVE
    ===================================== */
    @media (max-width: 768px) {
        #returns-filter {
            grid-template-columns: 1fr;
        }

        #returns-filter .filter-actions {
            grid-column: 1;
        }
    }
</style>

{{-- JUDUL HALAMAN --}}
<div class="toolbar">
    <div>
        <h1>Laporan Retur Pembelian dan Penjualan</h1>
        <p>Menampilkan retur yang telah diproses.</p>
    </div>
</div>

{{-- FORM FILTER --}}
<form id="returns-filter" class="panel filter-form" method="get">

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

    <div class="filter-actions">
        <button type="submit">Filter</button>

        <a
            class="button button-outline"
            href="{{ route('reports.returns') }}"
        >
            Reset
        </a>
    </div>

</form>

{{-- =====================================
     LAPORAN RETUR PEMBELIAN
===================================== --}}
<section class="panel" id="returns-report-purchase">

    <h2>
        Retur Pembelian · Rp
        {{ number_format((float) $purchaseTotal, 2, ',', '.') }}
    </h2>

    <table>
        <thead>
            <tr>
                <th>No. Retur</th>
                <th>Pembelian Asal</th>
                <th>Tanggal</th>
                <th>Total</th>
            </tr>
        </thead>

        <tbody>
            @forelse($purchaseReturns as $return)
                <tr>
                    <td>{{ $return->return_number }}</td>

                    <td>{{ $return->purchase_invoice_number }}</td>

                    <td>
                        {{ $return->transaction_date->format('d/m/Y') }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $return->total, 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        Belum ada retur pembelian terverifikasi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $purchaseReturns->links() }}

</section>

{{-- =====================================
     LAPORAN RETUR PENJUALAN
===================================== --}}
<section class="panel" id="returns-report-sale">

    <h2>
        Retur Penjualan · Rp
        {{ number_format((float) $saleTotal, 2, ',', '.') }}
    </h2>

    <table>
        <thead>
            <tr>
                <th>No. Retur</th>
                <th>Penjualan Asal</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Total</th>
            </tr>
        </thead>

        <tbody>
            @forelse($saleReturns as $return)
                <tr>
                    <td>{{ $return->return_number }}</td>

                    <td>{{ $return->sale_id }}</td>

                    <td>
                        {{ $return->sale?->customer?->name ?? '—' }}
                    </td>

                    <td>
                        {{ $return->transaction_date->format('d/m/Y') }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $return->total, 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        Belum ada retur penjualan terverifikasi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $saleReturns->links() }}

</section>

@endsection
