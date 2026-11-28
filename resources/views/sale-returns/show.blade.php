@extends('layouts.app', ['title' => 'Form Retur Penjualan'])

@section('content')
@php
    $sale = $saleReturn->sale;
    $customer = $sale?->customer;
    $salesPerson = $sale?->creator?->employee?->name
        ?? $sale?->creator?->name
        ?? '—';
    $returnSubtotal = (float) $saleReturn->details->sum('subtotal');
    $returnDpp = (float) ($saleReturn->taxable_amount ?? $returnSubtotal);
    $returnTax = (float) ($saleReturn->tax_amount ?? 0);
    $returnTotal = (float) $saleReturn->total;
    $minimumRows = 18;
@endphp

<div class="toolbar return-form-toolbar">
    <div>
        <h1>Form Retur Penjualan</h1>
        <p>Dokumen retur penjualan {{ $saleReturn->return_number }}.</p>
    </div>
    <div class="form-actions">
        <a class="button button-outline" href="{{ route('sale-returns.index') }}">Kembali</a>
        @if(auth()->user()->can('sale-returns.print'))
            <button type="button" onclick="window.print()">Cetak Form Retur</button>
        @endif
    </div>
</div>

<section class="return-form-sheet" aria-label="Form retur penjualan PT Inti Sukses Sumatera">
    <header class="return-form-header">
        <div class="return-form-company">
            <strong>PT. INTI SUKSES SUMATERA</strong>
            <span>Jl. Pasar Hilir No. 51 Pasar Gadang</span>
            <span>Padang - Sumatera Barat</span>
            <span>Telp. (0751) 812719 · Fax. (0751) 812719</span>
            <span>Email: intisuksesindonesia@gmail.com</span>
        </div>
        <div class="return-form-title-block">
            <span class="return-form-number">No. {{ $saleReturn->return_number }}</span>
            <h2>FORM RETUR</h2>
            <span class="return-form-reference">Referensi Faktur: {{ $sale?->receipt_number ?: $saleReturn->sale_id }}</span>
        </div>
    </header>

    <section class="return-form-meta">
        <div class="return-form-store">
            <div><span>Nama Toko</span><b>:</b><strong>{{ $customer?->name ?? '—' }}</strong></div>
            <div><span>Alamat Toko</span><b>:</b><span>{{ $customer?->address ?: '—' }}</span></div>
        </div>
        <div class="return-form-date-sales">
            <div><span>Tanggal</span><b>:</b><strong>{{ $saleReturn->transaction_date?->format('d/m/Y') }}</strong></div>
            <div><span>Sales</span><b>:</b><span>{{ $salesPerson }}</span></div>
        </div>
    </section>

    <div class="return-form-table-wrap">
        <table class="return-form-table">
            <colgroup>
                <col class="return-col-number">
                <col class="return-col-name">
                <col class="return-col-qty">
                <col class="return-col-price">
                <col class="return-col-amount">
                <col class="return-col-note">
            </colgroup>
            <thead>
                <tr>
                    <th>NO.</th>
                    <th>NAMA BARANG</th>
                    <th>QTY</th>
                    <th>@</th>
                    <th>JUMLAH</th>
                    <th>KET.</th>
                </tr>
            </thead>
            <tbody>
                @foreach($saleReturn->details as $index => $detail)
                    <tr>
                        <td class="return-center">{{ $index + 1 }}</td>
                        <td>{{ $detail->product?->name ?? $detail->product_code }}</td>
                        <td class="return-center">{{ rtrim(rtrim(number_format((float) $detail->quantity, 2, ',', '.'), '0'), ',') }} {{ $detail->product?->unit ?? 'PCS' }}</td>
                        <td class="return-money">{{ number_format((float) $detail->unit_price, 0, ',', '.') }}</td>
                        <td class="return-money">{{ number_format((float) $detail->subtotal, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                @endforeach
                @for($blank = $saleReturn->details->count(); $blank < $minimumRows; $blank++)
                    <tr class="return-empty-row">
                        <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="return-form-note-total">
        <div class="return-form-reason">
            <strong>Alasan Retur:</strong>
            <span>{{ $saleReturn->reason }}</span>
        </div>
        <div class="return-form-totals">
            <div><span>Subtotal Barang</span><strong>Rp {{ number_format($returnSubtotal, 0, ',', '.') }}</strong></div>
            @if($returnSubtotal > $returnDpp)
                <div><span>Potongan</span><strong>Rp {{ number_format($returnSubtotal - $returnDpp, 0, ',', '.') }}</strong></div>
            @endif
            <div><span>DPP Retur</span><strong>Rp {{ number_format($returnDpp, 0, ',', '.') }}</strong></div>
            <div><span>PPN {{ number_format((float) $saleReturn->tax_rate, 0, ',', '.') }}%</span><strong>Rp {{ number_format($returnTax, 0, ',', '.') }}</strong></div>
            <div class="return-total-final"><span>Total Retur</span><strong>Rp {{ number_format($returnTotal, 0, ',', '.') }}</strong></div>
        </div>
    </div>

    <footer class="return-form-signatures">
        <div><span>Diketahui Oleh,</span><i></i><small>SP / Manager</small></div>
        <div><span>Ditarik Oleh,</span><i></i><small>Tanda Tangan &amp; Stempel Toko</small></div>
        <div><span>Diketahui Oleh,</span><i></i><small>Driver / Helper</small></div>
        <div><span>Diketahui Oleh,</span><i></i><small>Gudang</small></div>
    </footer>
</section>
@endsection
