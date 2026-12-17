
@extends('layouts.app', ['title' => 'Detail Pembayaran Hutang'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Detail Pembayaran Hutang</h1>
        <p>{{ $payment->payment_number }} · <span class="badge">{{ ucfirst($payment->status) }}</span></p>
    </div>
    <a class="button button-outline" href="{{ request('from') === 'verification' ? route('payable-payments.verification-index') : route('payable-payments.index') }}">{{ request('from') === 'verification' ? 'Kembali ke Verif Hutang' : 'Kembali ke Pembayaran Hutang' }}</a>
</div>

@if($payment->status === 'pending' && auth()->user()->can('payable-payments.verify'))
    <div class="notice">Periksa informasi pembayaran dan faktur pembelian asal berikut sebelum mengambil keputusan.</div>
@endif

<section class="panel">
    <h2>Informasi Pengajuan Pembayaran</h2>
    <div class="form-grid">
        <div><span class="detail-label">Nomor Pembayaran</span><strong>{{ $payment->payment_number }}</strong></div>
        <div><span class="detail-label">Tanggal Pembayaran</span><strong>{{ $payment->transaction_date ? \Illuminate\Support\Carbon::parse($payment->transaction_date)->format('d/m/Y') : '—' }}</strong></div>
        <div><span class="detail-label">Nomor Faktur Pembelian</span><strong>{{ $purchase->invoice_number }}</strong></div>
        <div><span class="detail-label">Supplier</span><strong>{{ $purchase->supplier?->name ?? '—' }}</strong></div>
        <div><span class="detail-label">Sumber Dana</span><strong>{{ $payment->payment_method === 'bank' ? 'Bank' : 'Kas' }}</strong></div>
        <div><span class="detail-label">Diajukan Oleh</span><strong>{{ $payment->creator?->name ?? '—' }}</strong></div>
        <div><span class="detail-label">Tanggal Input</span><strong>{{ $payment->created_at ? \Illuminate\Support\Carbon::parse($payment->created_at)->format('d/m/Y H:i') : '—' }}</strong></div>
        <div><span class="detail-label">Nominal Pembayaran</span><strong>Rp {{ number_format((float) $payment->total, 2, ',', '.') }}</strong></div>
        <div><span class="detail-label">Status Pengajuan</span><strong>{{ ucfirst($payment->status) }}</strong></div>
    </div>
    @if($payment->status === 'rejected')
        <div class="notice error-notice" style="margin-top:18px"><strong>Alasan penolakan:</strong> {{ $payment->rejection_reason ?: 'Tidak ada keterangan.' }}</div>
    @elseif($payment->status === 'verified')
        <p style="margin-top:18px">Disetujui oleh {{ $payment->reviewer?->name ?? '—' }} pada {{ $payment->reviewed_at ? \Illuminate\Support\Carbon::parse($payment->reviewed_at)->format('d/m/Y H:i') : '—' }}.</p>
    @endif
</section>

<section class="panel">
    <h2>Rincian Faktur Pembelian Asal</h2>
    <div class="form-grid" style="margin-bottom:18px">
        <div><span class="detail-label">Tanggal Pembelian</span><strong>{{ $purchase->transaction_date ? \Illuminate\Support\Carbon::parse($purchase->transaction_date)->format('d/m/Y') : '—' }}</strong></div>
        <div><span class="detail-label">Jenis Pembayaran</span><strong>{{ $purchase->payment_type === 'credit' ? 'Kredit' : 'Tunai' }}</strong></div>
        <div><span class="detail-label">Jatuh Tempo</span><strong>{{ $purchase->due_date ? \Illuminate\Support\Carbon::parse($purchase->due_date)->format('d/m/Y') : '—' }}</strong></div>
        <div><span class="detail-label">Status Pembelian</span><strong>{{ ucfirst($purchase->status) }}</strong></div>
    </div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Kode Produk</th><th>Nama Produk</th><th>Qty</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
            <tbody>
                @forelse($purchase->details as $detail)
                    <tr>
                        <td>{{ $detail->product_code }}</td>
                        <td>{{ $detail->product?->name ?? '—' }}</td>
                        <td>{{ number_format((float) $detail->quantity, 2, ',', '.') }} {{ $detail->product?->unit ?? '' }}</td>
                        <td>Rp {{ number_format((float) $detail->unit_price, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tidak ada rincian barang pada faktur ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="transaction-summary detail-summary">
        <div><span>Subtotal Barang</span><strong>Rp {{ number_format((float) $purchase->details->sum('subtotal'), 2, ',', '.') }}</strong></div>
        <div><span>Biaya Angkut</span><strong>Rp {{ number_format((float) $purchase->shipping_cost, 2, ',', '.') }}</strong></div>
        <div><span>Diskon Pembelian</span><strong>Rp {{ number_format((float) $purchase->purchase_discount, 2, ',', '.') }}</strong></div>
        <div><span>Total PPN</span><strong>Rp {{ number_format((float) $purchase->tax_amount, 2, ',', '.') }}</strong></div>
        <div class="transaction-grand-total"><span>Total Faktur Pembelian</span><strong>Rp {{ number_format((float) $purchase->total, 2, ',', '.') }}</strong></div>
    </div>
</section>

<section class="panel">
    <h2>Posisi Saldo Utang</h2>
    <div class="transaction-summary" style="max-width:650px">
        <div><span>Total Faktur Pembelian</span><strong>Rp {{ number_format((float) $purchase->total, 2, ',', '.') }}</strong></div>
        <div><span>Pembayaran lain (pending/verified)</span><strong>Rp {{ number_format($otherPayments, 2, ',', '.') }}</strong></div>
        <div><span>Retur pembelian (pending/verified)</span><strong>Rp {{ number_format($reservedReturns, 2, ',', '.') }}</strong></div>
        <div><span>Saldo sebelum pengajuan ini</span><strong>Rp {{ number_format($balanceBeforePayment, 2, ',', '.') }}</strong></div>
        <div><span>Pengajuan pembayaran ini</span><strong>Rp {{ number_format((float) $payment->total, 2, ',', '.') }}</strong></div>
        <div class="transaction-grand-total"><span>Estimasi sisa setelah disetujui</span><strong>Rp {{ number_format($balanceAfterPayment, 2, ',', '.') }}</strong></div>
        <small>Perhitungan saldo memasukkan pembayaran dan retur lain yang berstatus pending atau verified. Estimasi ini bukan perubahan saldo sebelum pengajuan disetujui.</small>
    </div>
</section>

@if($payment->status === 'pending' && auth()->user()->can('payable-payments.verify'))
<section class="panel">
    <h2>Keputusan Verifikasi</h2>
    <p>Pastikan nominal dan sumber dana pembayaran sesuai dengan informasi yang diperiksa. Setelah disetujui, sistem akan memproses jurnal pembayaran utang.</p>
    <div class="verification-actions verification-detail-actions">
        <form method="post" action="{{ route('payable-payments.verify', $payment) }}" class="verification-approve-form">
            @csrf
            <button type="submit">Setujui Pembayaran</button>
        </form>
        <button type="button" class="danger verification-reject-trigger" data-open-reject-dialog data-reject-url="{{ route('payable-payments.reject', $payment) }}" data-reject-label="pembayaran hutang ini">Tolak</button>
    </div>
</section>
@include('components.verification-reject-dialog')
@endif
@endsection
