@php($verificationPage = ($viewMode ?? 'payments') === 'verification')
@extends('layouts.app', ['title' => $verificationPage ? 'Verif Hutang' : 'Pembayaran Hutang'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $verificationPage ? 'Verif Hutang' : 'Pembayaran Hutang' }}</h1>
        <p>{{ $verificationPage
            ? 'Periksa pengajuan pembayaran untuk setiap faktur pembelian sebelum disetujui atau ditolak.'
            : 'Input pembayaran utang yang ditujukan ke faktur pembelian kredit. Nomor pembayaran dibuat otomatis oleh sistem.' }}</p>
    </div>
    @if(! $verificationPage)
        @can('payable-payments.manage')
            <a class="button" href="{{ route('payable-payments.create') }}">Input Pembayaran Hutang</a>
        @endcan
    @endif
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No. Pembayaran</th>
                    <th>No. Faktur Pembelian</th>
                    <th>Supplier</th>
                    <th>Tanggal Pembayaran</th>
                    <th>Sumber Dana</th>
                    <th>Nominal Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td><strong>{{ $payment->payment_number }}</strong></td>
                        <td>{{ $payment->purchase_invoice_number }}</td>
                        <td>{{ $payment->purchase?->supplier?->name ?? '—' }}</td>
                        <td>{{ $payment->transaction_date->format('d M Y') }}</td>
                        <td>{{ $payment->payment_method === 'bank' ? 'Bank' : 'Kas' }}</td>
                        <td>Rp {{ number_format((float) $payment->total, 2, ',', '.') }}</td>
                        <td><span class="badge">{{ ucfirst($payment->status) }}</span></td>
                        <td class="verification-cell">
                            <div class="payable-verification-row">
                                <a class="button button-outline" href="{{ route('payable-payments.show', ['payablePayment' => $payment, 'from' => $verificationPage ? 'verification' : 'payments']) }}">
                                    {{ $verificationPage ? 'Periksa Detail' : 'Lihat Detail' }}
                                </a>
                                @if($verificationPage && $payment->status === 'pending' && auth()->user()->can('payable-payments.verify'))
                                    <div class="verification-actions">
                                        <form method="post" action="{{ route('payable-payments.verify', $payment) }}" class="verification-approve-form">
                                            @csrf
                                            <button type="submit">Setuju</button>
                                        </form>
                                        <button type="button" class="danger verification-reject-trigger"
                                            data-open-reject-dialog
                                            data-reject-url="{{ route('payable-payments.reject', $payment) }}"
                                            data-reject-label="pembayaran hutang {{ $payment->payment_number }}">Tolak</button>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">{{ $verificationPage ? 'Belum ada pengajuan pembayaran utang yang menunggu verifikasi.' : 'Belum ada pembayaran utang yang diinput.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</section>
@if($verificationPage)
    @include('components.verification-reject-dialog')
@endif
@endsection
