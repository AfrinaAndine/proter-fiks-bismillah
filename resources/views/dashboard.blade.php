
@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<section class="intro">
    <h1>Ringkasan {{ auth()->user()->getRoleNames()->first() }}</h1>
    <p>Informasi ditampilkan sesuai hak akses akun Anda di VOGILE.</p>
</section>

<div class="cards">
    @if($canViewSales)
        <article>
            <small>Penjualan terverifikasi</small>
            <strong>Rp {{ number_format((float) $verifiedSales, 0, ',', '.') }}</strong>
        </article>
        <article>
            <small>Retur penjualan terverifikasi</small>
            <strong>Rp {{ number_format((float) $salesReturns, 0, ',', '.') }}</strong>
        </article>
    @endif

    @if($canViewPurchases)
        <article>
            <small>Pembelian terverifikasi</small>
            <strong>Rp {{ number_format((float) $verifiedPurchases, 0, ',', '.') }}</strong>
        </article>
    @endif

    @if($canViewPending)
        <article>
            <small>Menunggu pemeriksaan</small>
            <strong>{{ number_format($pendingCount, 0, ',', '.') }} transaksi</strong>
        </article>
    @endif
</div>

@if($canViewStock)
    <section class="panel" id="dashboard-stock">
        <h2>Stok Terendah</h2>

        <style>
            #dashboard-stock table {
                width: 100%;
                border-collapse: collapse;
            }

            #dashboard-stock table thead th {
                text-align: center !important;
                vertical-align: middle;
            }

            #dashboard-stock table tbody td:last-child {
                text-align: center;
                vertical-align: middle;
            }
        </style>

        <table>
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Kode</th>
                    <th>Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->code }}</td>
                        <td>{{ number_format((float) $product->stock_quantity, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">Belum ada data barang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endif

@if(! $canViewSales && ! $canViewPurchases && ! $canViewStock && ! $canViewPending)
    <section class="panel">
        <p>Belum ada ringkasan yang ditetapkan untuk role ini.</p>
    </section>
@endif
@endsection
