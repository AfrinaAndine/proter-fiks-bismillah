
@extends('layouts.app', ['title' => 'Laporan Pembelian'])

@section('content')

<style>
    /* Header seluruh kolom rata tengah */
    #purchases-report table thead th {
        text-align: center !important;
        vertical-align: middle;
    }

    /* Data tanggal dan jenis rata tengah */
    #purchases-report table tbody td:nth-child(2),
    #purchases-report table tbody td:nth-child(3) {
        text-align: center !important;
        vertical-align: middle;
    }
</style>

<div class="toolbar">
    <div>
        <h1>Laporan Pembelian</h1>
        <p>Hanya pembelian yang telah disetujui yang ditampilkan.</p>
    </div>
</div>

<form class="panel filter-form journal-filter" method="get">
    <label>Dari tanggal
        <input type="date" lang="id" name="from" value="{{ $filters['from'] ?? '' }}">
    </label>

    <label>Sampai tanggal
        <input type="date" lang="id" name="to" value="{{ $filters['to'] ?? '' }}">
    </label>

    <label>Supplier
        <select name="supplier_code">
            <option value="">Semua Supplier</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->supplier_code }}" @selected(($filters['supplier_code'] ?? '') === $supplier->supplier_code)>
                    {{ $supplier->name }}
                </option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>
        <a class="button button-outline" href="{{ route('reports.purchases') }}">Reset</a>
    </div>
</form>

<section class="panel" id="purchases-report">
    <h2>Total pembelian terverifikasi: Rp {{ number_format((float) $total, 2, ',', '.') }}</h2>

    <table>
        <thead>
            <tr>
                <th>No. Pembelian</th>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Total</th>
                <th>Dibuat oleh</th>
            </tr>
        </thead>

        <tbody>
            @forelse($purchases as $purchase)
                <tr>
                    <td>{{ $purchase->invoice_number }}</td>
                    <td>{{ $purchase->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $purchase->payment_type === 'credit' ? 'Kredit' : 'Tunai' }}</td>
                    <td>Rp {{ number_format((float) $purchase->total, 2, ',', '.') }}</td>
                    <td>{{ $purchase->creator?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Tidak ada pembelian terverifikasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $purchases->links() }}
</section>

@endsection
