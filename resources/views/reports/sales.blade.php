
@extends('layouts.app', ['title' => 'Laporan Penjualan'])

@section('content')

<style>
    /* Semua nama kolom rata tengah */
    #sales-report table thead th {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* Data tanggal rata tengah */
    #sales-report table tbody td:nth-child(2) {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* Data jenis (Tunai/Kredit) rata tengah */
    #sales-report table tbody td:nth-child(4) {
        text-align: center !important;
        vertical-align: middle !important;
    }
</style>

<div class="toolbar">
    <div>
        <h1>Laporan Penjualan</h1>
        <p>Hanya penjualan yang telah disetujui yang ditampilkan.</p>
    </div>
</div>

<form class="panel filter-form journal-filter" method="get">
    <label>Dari tanggal
        <input type="date" lang="id" name="from" value="{{ $filters['from'] ?? '' }}">
    </label>

    <label>Sampai tanggal
        <input type="date" lang="id" name="to" value="{{ $filters['to'] ?? '' }}">
    </label>

    <label>Pelanggan
        <select name="customer_id">
            <option value="">Semua Pelanggan</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" @selected(($filters['customer_id'] ?? '') === $customer->id)>
                    {{ $customer->name }}
                </option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>
        <a class="button button-outline" href="{{ route('reports.sales') }}">Reset</a>
    </div>
</form>

<section class="panel" id="sales-report">
    <h2>
        Total penjualan terverifikasi:
        Rp {{ number_format((float) $total, 2, ',', '.') }}
    </h2>

    <table>
        <thead>
            <tr>
                <th>No. Penjualan</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Jenis</th>
                <th>Total</th>
                <th>Dibuat oleh</th>
            </tr>
        </thead>

        <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td>{{ $sale->id }}</td>

                    <td>
                        {{ $sale->transaction_date->format('d/m/Y') }}
                    </td>

                    <td>{{ $sale->customer->name }}</td>

                    <td>
                        {{ $sale->payment_type === 'credit' ? 'Kredit' : 'Tunai' }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $sale->total, 2, ',', '.') }}
                    </td>

                    <td>{{ $sale->creator?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        Tidak ada penjualan terverifikasi pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $sales->links() }}
</section>

@endsection
