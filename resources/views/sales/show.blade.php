
@extends('layouts.app', ['title' => 'Faktur Penjualan'])

@section('content')
<div class="toolbar invoice-toolbar">
    <div>
        <h1>Faktur Penjualan</h1>
        <p>Nomor faktur dibuat otomatis dan tersimpan bersama data transaksi penjualan.</p>
    </div>
    <div class="form-actions">
        <a class="button button-outline" href="{{ route('sales.index') }}">Kembali</a>
        @if($sale->status === 'verified' && auth()->user()->can('sales-invoices.print'))
            <button type="button" onclick="window.print()">Cetak Faktur</button>
        @endif
    </div>
</div>

@php
    $saleStatus = strtolower(trim((string) $sale->status));
    $isCreditSale = $sale->payment_type === 'credit';
@endphp
@if($saleStatus === 'pending')
    @can('sales.verify')
        <section class="panel verification-decision-panel" style="margin-bottom: 20px;">
            <div class="toolbar" style="margin-bottom: 0;">
                <div>
                    <h2>Verifikasi Penjualan</h2>
                    <p>Periksa faktur ini terlebih dahulu, kemudian pilih Setujui atau Tolak.</p>
                </div>
                <div class="verification-actions verification-detail-actions">
                    <form method="post" action="{{ route('sales.verify', $sale) }}" class="verification-approve-form">
                        @csrf
                        <button type="submit">Setujui</button>
                    </form>
                    <button type="button" class="danger verification-reject-trigger"
                        data-open-reject-dialog
                        data-reject-url="{{ route('sales.reject', $sale) }}"
                        data-reject-label="penjualan ini">Tolak</button>
                </div>
            </div>
        </section>
        @include('components.verification-reject-dialog')
    @endcan
@endif

@php
    $transactionDate = $sale->transaction_date;
    $dueDate = $sale->due_date;
    $daysToDue = $isCreditSale && $dueDate ? max(0, $transactionDate->diffInDays($dueDate)) : null;
    $formattedDays = $daysToDue !== null ? str_pad((string) $daysToDue, 2, '0', STR_PAD_LEFT) : null;

    $receiptSubtotal = (float) $sale->details->sum('subtotal');
    $receiptDiscount = (float) ($sale->sales_discount ?? 0);
    $remainingDiscount = $receiptDiscount;
    $receiptRows = [];

    foreach ($sale->details->values() as $index => $detail) {
        $lineSubtotal = (float) $detail->subtotal;
        $isLast = $index === $sale->details->count() - 1;
        $allocatedPromo = $isLast
            ? $remainingDiscount
            : ($receiptSubtotal > 0 ? round($receiptDiscount * $lineSubtotal / $receiptSubtotal, 2) : 0);
        $allocatedPromo = min($lineSubtotal, max(0, $allocatedPromo), max(0, $remainingDiscount));
        $remainingDiscount = round($remainingDiscount - $allocatedPromo, 2);

        $receiptRows[] = [
            'detail' => $detail,
            'promo' => $allocatedPromo,
            'amount' => round($lineSubtotal - $allocatedPromo, 2),
        ];
    }

    $receiptDpp = round(array_sum(array_column($receiptRows, 'amount')), 2);
    $receiptTax = (float) $sale->tax_amount;
    $receiptTotal = (float) $sale->total;
    $salesmanCode = $sale->creator?->employee?->employee_code
        ?? $sale->creator?->username
        ?? $sale->creator?->name
        ?? '—';
@endphp

@if($sale->status !== 'verified')
    <div class="notice">Pratinjau faktur — transaksi berstatus {{ strtoupper($sale->status) }} dan belum disetujui. Dokumen final tersedia setelah verifikasi.</div>
@endif

<section class="company-invoice" aria-label="Faktur penjualan PT Inti Sukses Sumatera">
    <header class="company-invoice-head">
        <div class="invoice-company">
            <strong>PT. Inti Sukses Sumatera</strong>
            <span>Jl. Pasar Hilir No. 51</span>
            <span>No. Telp: 0751-812719</span>
        </div>
        <div class="invoice-heading">
            <strong>FAKTUR</strong>
            <b>{{ $isCreditSale ? $formattedDays . ' HARI' : 'TUNAI' }}</b>
        </div>
    </header>

    <section class="invoice-parties-meta">
        <div class="invoice-customer-block">
            <div class="invoice-address-row">
                <span>Dikirim Kepada</span>
                <b>:</b>
                <div class="invoice-customer-value">
                    <strong>{{ $sale->customer?->id }}</strong>
                    <span>{{ $sale->customer?->name ?? '—' }}</span>
                </div>
            </div>
            <div class="invoice-address-row invoice-address-detail">
                <span>Alamat</span>
                <b>:</b>
                <span>{{ $sale->customer?->address ?: 'Alamat belum diisi pada Master Pelanggan' }}</span>
            </div>
        </div>

        <dl class="invoice-document-meta">
            <div><dt>No. Faktur</dt><dd>: {{ $sale->receipt_number }}</dd></div>
            <div><dt>Tanggal</dt><dd>: {{ $transactionDate->format('d/m/Y') }}</dd></div>
            @if($isCreditSale && $dueDate)
                <div><dt>Jatuh Tempo</dt><dd>: {{ $dueDate->format('d/m/Y') }}</dd></div>
            @endif
            <div><dt>Salesman</dt><dd>: {{ $salesmanCode }} <span class="invoice-page-number">Page 1 of 1</span></dd></div>
        </dl>
    </section>

    <div class="company-invoice-table-wrap">
        <table class="company-invoice-table">
            <colgroup>
                <col class="col-code"><col class="col-product"><col class="col-qty"><col class="col-unit">
                <col class="col-price"><col class="col-disc"><col class="col-disc"><col class="col-promo"><col class="col-disc"><col class="col-amount">
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2">Kode</th>
                    <th rowspan="2">Nama Produk</th>
                    <th rowspan="2">Qty</th>
                    <th rowspan="2">U/M</th>
                    <th rowspan="2">@</th>
                    <th colspan="2">Disc (%)</th>
                    <th rowspan="2">Disc<br>Promo</th>
                    <th rowspan="2">Disc3</th>
                    <th rowspan="2">Amount</th>
                </tr>
                <tr><th>Disc1</th><th>Disc2</th></tr>
            </thead>
            <tbody>
                @forelse($receiptRows as $row)
                    @php($detail = $row['detail'])
                    <tr>
                        <td class="invoice-code">{{ $detail->product_code }}</td>
                        <td class="invoice-product-name">{{ $detail->product?->name ?? '—' }}</td>
                        <td class="invoice-number">{{ number_format((float) $detail->quantity, 2, ',', '.') }}</td>
                        <td class="invoice-center">{{ $detail->product?->unit ?? 'PCS' }}</td>
                        <td class="invoice-number">{{ number_format((float) $detail->unit_price, 0, ',', '.') }}</td>
                        <td class="invoice-number">0</td>
                        <td class="invoice-number">0</td>
                        <td class="invoice-number">{{ number_format((float) $row['promo'], 0, ',', '.') }}</td>
                        <td class="invoice-number">0</td>
                        <td class="invoice-number">{{ number_format((float) $row['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="invoice-empty">Belum ada detail barang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <section class="invoice-bottom">
        <div class="invoice-terms">
            <p>Barang diterima dalam keadaan baik dan cukup</p>
            <p>Pembayaran dengan Giro/Cek dianggap sah apabila telah dapat diuangkan</p>
            <p>Claim setelah pengantaran meninggalkan tempat tidak dilayani</p>
            <p>Pembayaran transfer hanya dapat diterima ke rekening bank BRI<br><strong>005801004899307 &nbsp; a/n Inti Sukses Sumatera</strong></p>
            <p><strong>*Diskon barang berlaku sesuai TOP</strong></p>
        </div>
        <div class="invoice-totals">
            <div><span>Total:</span><strong>Rp {{ number_format($receiptDpp, 0, ',', '.') }}</strong></div>
            <div><span>PPN {{ number_format((float) $sale->tax_rate, 0) }}%:</span><strong>Rp {{ number_format($receiptTax, 0, ',', '.') }}</strong></div>
            <div class="invoice-total-final"><span>Total:</span><strong>Rp {{ number_format($receiptTotal, 0, ',', '.') }}</strong></div>
        </div>
    </section>

    <footer class="invoice-signatures">
        <div><span>Accounting</span><i></i></div>
        <div><span>Supervisor</span><i></i></div>
        <div><span>Toko / Penerima</span><i></i><small>{{ $sale->customer?->name }}</small></div>
        <div><span>Dibawa oleh</span><i></i></div>
    </footer>
</section>

@endsection
