@extends('layouts.app', ['title' => 'Detail Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $purchase->invoice_number }}</h1>
        <p>{{ $purchase->transaction_date->format('d M Y') }} · <span class="badge">{{ $purchase->status }}</span></p>
    </div>
    <a class="button button-outline" href="{{ route('purchases.index') }}">Kembali</a>
</div>

<section class="panel">
    <div class="form-grid">
        <div><span class="detail-label">Supplier</span><strong>{{ $purchase->supplier?->name ?? '—' }}</strong></div>
        <div><span class="detail-label">Jenis Pembelian</span><strong>{{ $purchase->payment_type === 'cash' ? 'Tunai' : 'Kredit' }}</strong></div>
    </div>
    <div class="form-section-heading">
        <h2>Dokumen Struk / Faktur Pemasok</h2>
        @if($purchase->receipt_path)
            <p>{{ $purchase->receipt_original_name ?: 'Dokumen pembelian' }} · <a href="{{ route('purchases.receipt', $purchase) }}">Unduh Dokumen</a></p>
        @else
            <p>Belum ada dokumen struk atau faktur yang diunggah untuk pembelian ini.</p>
        @endif
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>Kode</th><th>Barang</th><th>Jumlah</th><th>Harga Beli</th><th>Subtotal</th><th>Status PPN</th><th>PPN Baris</th><th>HPP FIFO/Unit</th></tr>
            </thead>
            <tbody>
                @foreach($purchase->details as $detail)
                    <tr>
                        <td>{{ $detail->product_code }}</td>
                        <td>{{ $detail->product?->name ?? '—' }}</td>
                        <td>{{ number_format((float) $detail->quantity, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->unit_price, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td>
                        <td><span class="badge {{ (float) $detail->tax_rate > 0 ? '' : 'badge-muted' }}">{{ $detail->tax?->name ?? ((float) $detail->tax_rate > 0 ? 'PPN '.number_format((float) $detail->tax_rate, 2, ',', '.').'%' : 'Non-PPN') }}</span></td>
                        <td>Rp {{ number_format((float) $detail->tax_amount, 2, ',', '.') }}</td>
                        <td>{{ $detail->unit_cost !== null ? 'Rp '.number_format((float) $detail->unit_cost, 6, ',', '.') : 'Menunggu verifikasi' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @php
        $purchaseSubtotal = (float) $purchase->details->sum('subtotal');
        $purchaseNet = max(0, $purchaseSubtotal + (float) $purchase->shipping_cost - (float) $purchase->purchase_discount);
        $taxCalculation = app(\App\Services\ItemTaxService::class)->calculate($purchase->details, $purchaseNet);
    @endphp
    <div class="transaction-summary detail-summary">
        <div><span>Subtotal Barang</span><strong>Rp {{ number_format($purchaseSubtotal, 2, ',', '.') }}</strong></div>
        <div><span>Biaya Angkut</span><strong>Rp {{ number_format((float) $purchase->shipping_cost, 2, ',', '.') }}</strong></div>
        <div><span>Diskon</span><strong>Rp {{ number_format((float) $purchase->purchase_discount, 2, ',', '.') }}</strong></div>
        <div><span>DPP Kena PPN</span><strong>Rp {{ number_format($taxCalculation['taxable_amount'], 2, ',', '.') }}</strong></div>
        <div><span>DPP Non-PPN</span><strong>Rp {{ number_format($taxCalculation['non_taxable_amount'], 2, ',', '.') }}</strong></div>
        <div><span>Total PPN</span><strong>Rp {{ number_format((float) $purchase->tax_amount, 2, ',', '.') }}</strong></div>
        <div class="transaction-grand-total"><span>Total Pembelian</span><strong>Rp {{ number_format((float) $purchase->total, 2, ',', '.') }}</strong></div>
    </div>
</section>
@endsection
