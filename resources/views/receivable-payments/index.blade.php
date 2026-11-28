@php($verificationPage = ($viewMode ?? 'payments') === 'verification')
@extends('layouts.app', ['title' => $verificationPage ? 'Verif Piutang' : 'Pembayaran Piutang'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $verificationPage ? 'Verif Piutang' : 'Pembayaran Piutang' }}</h1>
        <p>{{ $verificationPage
            ? 'Periksa pengajuan pembayaran piutang yang masih menunggu persetujuan. Buka detail untuk memeriksa faktur dan saldo sebelum menyetujui atau menolak.'
            : 'Input dan riwayat pembayaran piutang berdasarkan faktur penjualan kredit. Nomor pembayaran dibuat otomatis oleh sistem.' }}</p>
    </div>
    @if(! $verificationPage)
        @can('receivable-payments.manage')
            <a class="button" href="{{ route('receivable-payments.create') }}">Input Pembayaran Piutang</a>
        @endcan
    @endif
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>No. Pembayaran</th><th>Penjualan</th><th>Pelanggan</th><th>Tanggal</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td><strong>{{ $payment->payment_number }}</strong></td>
                        <td>{{ $payment->sale_id }}</td>
                        <td>{{ $payment->sale?->customer?->name ?? '—' }}</td>
                        <td>{{ $payment->transaction_date->format('d M Y') }}</td>
                        <td>Rp {{ number_format((float) $payment->total, 2, ',', '.') }}</td>
                        <td><span class="badge">{{ ucfirst($payment->status) }}</span></td>
                        <td>
                            <a class="button button-outline" href="{{ route('receivable-payments.show', ['receivablePayment' => $payment, 'from' => $verificationPage ? 'verification' : 'payments']) }}">
                                {{ $verificationPage ? 'Periksa Detail' : 'Lihat Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ $verificationPage ? 'Belum ada pembayaran piutang yang menunggu verifikasi.' : 'Belum ada pembayaran piutang yang diinput.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</section>
@endsection
