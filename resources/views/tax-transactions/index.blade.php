@extends('layouts.app', ['title' => 'Transaksi Pajak'])

@php($rp = fn ($value) => 'Rp '.number_format((float) $value, 2, ',', '.'))

@section('content')
<div class="toolbar">
    <div><h1>Transaksi Pajak (PPh 25 &amp; PPh 29)</h1><p>PPh 25 dibayar tiap bulan sebagai angsuran; di akhir tahun beban PPh Badan dikurangi PPh 25 dan sisanya disetor sebagai PPh 29. Semua dibayar dari Kas/Bank. Diinput Kepala Admin, dicatat ke jurnal umum setelah diverifikasi Owner, sehingga Laba Rugi menampilkan laba setelah pajak.</p></div>
    @can('tax-transactions.manage')<a class="button" href="{{ route('tax-transactions.create') }}">Catat Transaksi Pajak</a>@endcan
</div>

<section class="panel"><div class="table-responsive"><table>
<thead><tr><th>Kode</th><th>Tanggal</th><th>Jenis</th><th>Masa / Tahun</th><th>Laba Sebelum Pajak</th><th>Nominal</th><th>Jurnal</th><th>No. Bukti</th><th>Keterangan</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($transactions as $tax)
<tr>
    <td>{{ $tax->id }}</td>
    <td>{{ $tax->transaction_date->format('d M Y') }}</td>
    <td>{{ $tax->typeLabel() }}</td>
    <td>{{ $tax->tax_period }}</td>
    <td>{{ $tax->profit_before_tax !== null ? $rp($tax->profit_before_tax) : '—' }}</td>
    <td>{{ $rp($tax->amount) }}</td>
    <td>Dr {{ $tax->debitAccount?->name ?? $tax->debit_account_code }}@if(! $tax->isPph25() && (float) $tax->prepaid_amount > 0)<br>Cr {{ $tax->prepaidAccount?->name ?? $tax->prepaid_account_code }} {{ $rp($tax->prepaid_amount) }}@endif
        @if($tax->isPph25() || $tax->cashAmount() > 0)<br>Cr {{ $tax->creditAccount?->name ?? $tax->credit_account_code }}@unless($tax->isPph25()) {{ $rp($tax->cashAmount()) }} (PPh 29)@endunless @endif</td>
    <td>{{ $tax->reference_number ?: '—' }}</td>
    <td>{{ $tax->description ?: '—' }}@if($tax->status === 'rejected' && $tax->rejection_reason)<br><small class="error">Ditolak: {{ $tax->rejection_reason }}</small>@endif</td>
    <td><span class="badge">{{ $tax->status }}</span></td>
    <td>
        @if($tax->status === 'pending' && auth()->user()->can('tax-transactions.verify'))
            <div class="verification-actions">
                <form method="post" action="{{ route('tax-transactions.verify', $tax) }}" class="verification-approve-form">@csrf<button type="submit">Verifikasi</button></form>
                <button type="button" class="danger verification-reject-trigger" data-open-reject-dialog data-reject-url="{{ route('tax-transactions.reject', $tax) }}" data-reject-label="transaksi pajak {{ $tax->id }}">Tolak</button>
            </div>
        @else
            —
        @endif
    </td>
</tr>
@empty
<tr><td colspan="11">Belum ada transaksi pajak yang dicatat.</td></tr>
@endforelse
</tbody></table></div>{{ $transactions->links() }}</section>

@include('components.verification-reject-dialog')
@endsection
