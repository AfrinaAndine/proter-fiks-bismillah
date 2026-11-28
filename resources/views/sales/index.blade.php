@extends('layouts.app', ['title' => auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage') ? 'Verifikasi Penjualan' : 'Penjualan'])
@section('content')
@php($verificationOnly = auth()->user()->can('sales.verify') && ! auth()->user()->can('sales.manage'))
<div class="toolbar">
    <div>
        <h1>{{ $verificationOnly ? 'Verifikasi Penjualan' : 'Penjualan' }}</h1>
        <p>{{ $verificationOnly ? 'Periksa penjualan yang diajukan Sales. Setujui atau tolak setelah pemeriksaan.' : 'Input dan pantau transaksi penjualan. Transaksi yang diajukan menunggu pemeriksaan Admin Penjualan.' }}</p>
    </div>
    @can('sales.manage')<a class="button" href="{{ route('sales.create') }}">Input Penjualan</a>@endcan
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead><tr><th>No. Faktur</th><th>ID Transaksi</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td><a href="{{ route('sales.show',$sale) }}">{{ $sale->receipt_number ?? '—' }}</a></td>
                    <td>{{ $sale->id }}</td>
                    <td>{{ $sale->customer->name }}</td>
                    <td>{{ $sale->transaction_date->format('d M Y') }}</td>
                    <td>Rp {{ number_format($sale->total,0,',','.') }}</td>
                    <td><span class="badge">{{ $sale->status }}</span></td>
                    <td class="verification-cell">
                        <div class="verification-actions">
                            <a class="button button-outline" href="{{ route('sales.show',$sale) }}">Lihat Faktur</a>
                            @if($sale->status === 'pending' && auth()->user()->can('sales.verify'))
                                <form method="post" action="{{ route('sales.verify',$sale) }}" class="verification-approve-form">@csrf<button type="submit">Setuju</button></form>
                                <button type="button" class="danger verification-reject-trigger" data-open-reject-dialog data-reject-url="{{ route('sales.reject',$sale) }}" data-reject-label="penjualan ini">Tolak</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada penjualan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $sales->links() }}
</section>
@include('components.verification-reject-dialog')
@endsection
