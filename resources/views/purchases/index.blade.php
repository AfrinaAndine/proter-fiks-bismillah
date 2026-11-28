@extends('layouts.app', ['title' => auth()->user()->can('purchases.verify') && ! auth()->user()->can('purchases.manage') ? 'Verifikasi Pembelian' : 'Pembelian'])
@section('content')
@php($verificationOnly = auth()->user()->can('purchases.verify') && ! auth()->user()->can('purchases.manage'))
<div class="toolbar">
    <div>
        <h1>{{ $verificationOnly ? 'Verifikasi Pembelian' : 'Pembelian' }}</h1>
        <p>{{ $verificationOnly ? 'Periksa dokumen struk/faktur yang dilampirkan Admin Pembelian sebelum menyetujui atau menolak transaksi.' : 'Input dan pantau transaksi pembelian. Pembelian yang diajukan menunggu pemeriksaan Kepala Admin.' }}</p>
    </div>
    @can('purchases.manage')<a class="button" href="{{ route('purchases.create') }}">Input Pembelian</a>@endcan
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>Faktur</th><th>Tanggal</th><th>Supplier</th><th>Total</th><th>Status</th><th>Dokumen Struk/Faktur</th><th>Aksi Verifikasi</th></tr>
            </thead>
            <tbody>
                @forelse($purchases as $purchase)
                    <tr>
                        <td>{{ $purchase->invoice_number }}</td>
                        <td>{{ $purchase->transaction_date->format('d M Y') }}</td>
                        <td>{{ $purchase->supplier?->name ?? '—' }}</td>
                        <td>Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                        <td><span class="badge">{{ $purchase->status }}</span></td>
                        <td>
                            @if($purchase->receipt_path)
                                <a href="{{ route('purchases.receipt', $purchase) }}" target="_blank" rel="noopener">Lihat Dokumen</a>
                                <small class="field-hint">{{ $purchase->receipt_original_name ?: 'Dokumen pembelian terlampir' }}</small>
                            @else
                                <span class="muted">Dokumen belum diunggah</span>
                            @endif
                        </td>
                        <td class="verification-cell">
                            @if($purchase->status === 'pending' && auth()->user()->can('purchases.verify'))
                                <div class="verification-actions">
                                    <form method="post" action="{{ route('purchases.verify', $purchase) }}" class="verification-approve-form">@csrf<button type="submit">Setujui</button></form>
                                    <button type="button" class="danger verification-reject-trigger" data-open-reject-dialog data-reject-url="{{ route('purchases.reject', $purchase) }}" data-reject-label="pembelian ini">Tolak</button>
                                </div>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada pembelian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $purchases->links() }}
</section>
@include('components.verification-reject-dialog')
@endsection
