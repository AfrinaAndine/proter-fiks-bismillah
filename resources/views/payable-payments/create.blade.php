@extends('layouts.app', ['title' => 'Input Pembayaran Hutang'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Input Pembayaran Hutang</h1>
        <p>Catat pembayaran untuk satu faktur pembelian kredit yang sudah disetujui.</p>
    </div>
    <a class="button button-outline" href="{{ route('payable-payments.index') }}">Kembali</a>
</div>

<form class="panel form" method="post" action="{{ route('payable-payments.store') }}">
    @csrf
    <section class="notice" style="margin-bottom:18px">
        <strong>Nomor pembayaran dibuat otomatis.</strong>
        <div>Sistem akan membuat nomor dengan awalan PH- setelah pembayaran disimpan. Nomor tidak perlu diketik atau dipilih secara manual.</div>
    </section>

    <label>Faktur Pembelian yang Dibayar
        <select name="purchase_invoice_number" id="purchase-invoice-select" required>
            <option value="">Pilih faktur pembelian kredit</option>
            @foreach($purchases as $purchase)
                <option
                    value="{{ $purchase->invoice_number }}"
                    data-outstanding="{{ number_format((float) $purchase->outstanding, 2, '.', '') }}"
                    data-total="{{ number_format((float) $purchase->total, 2, '.', '') }}"
                    data-supplier="{{ $purchase->supplier?->name ?? '—' }}"
                    @selected(old('purchase_invoice_number') === $purchase->invoice_number)
                >{{ $purchase->invoice_number }} — {{ $purchase->supplier?->name ?? 'Supplier tidak tersedia' }} — Sisa utang Rp {{ number_format((float) $purchase->outstanding, 2, ',', '.') }}</option>
            @endforeach
        </select>
        <small>Pembayaran harus dihubungkan dengan faktur pembelian tertentu. Hanya pembelian kredit yang sudah disetujui dan masih memiliki saldo utang yang dapat dipilih.</small>
        @if($purchases->isEmpty())
            <small>Tidak ada faktur pembelian kredit dengan saldo utang yang dapat dibayar.</small>
        @endif
        @error('purchase_invoice_number')<small class="error">{{ $message }}</small>@enderror
    </label>

    <div id="purchase-payment-summary" class="form-grid" hidden>
        <div><span class="detail-label">Supplier</span><strong id="selected-purchase-supplier">—</strong></div>
        <div><span class="detail-label">Total Faktur Pembelian</span><strong id="selected-purchase-total">—</strong></div>
        <div><span class="detail-label">Sisa Utang yang Dapat Dibayar</span><strong id="selected-purchase-outstanding">—</strong></div>
    </div>

    <label>Tanggal Pembayaran
        <input type="date" lang="id" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
        @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
    </label>

    <label>Sumber Dana
        <select name="payment_method" required>
            <option value="">Pilih sumber dana</option>
            @foreach($paymentMethods as $method)
                <option value="{{ $method->condition_key }}" @selected(old('payment_method', 'cash') === $method->condition_key)>{{ $method->account_code }} — {{ $method->account_name }}</option>
            @endforeach
        </select>
        @if($paymentMethods->isEmpty())<small class="error">Akun Kas/Bank belum tersedia atau belum aktif pada Master COA.</small>@endif
        @error('payment_method')<small class="error">{{ $message }}</small>@enderror
    </label>

    <label>Nominal Pembayaran
        <input type="number" id="payable-payment-total" name="total" value="{{ old('total') }}" min="0.01" step="0.01" required>
        <small>Nominal tidak boleh melebihi sisa utang faktur pembelian yang dipilih. Pembayaran dapat dilakukan sebagian maupun seluruhnya.</small>
        @error('total')<small class="error">{{ $message }}</small>@enderror
    </label>

    <button type="submit" @disabled($purchases->isEmpty() || $paymentMethods->isEmpty())>Simpan Pembayaran Hutang</button>
</form>

<script>
(() => {
    const purchaseSelect = document.getElementById('purchase-invoice-select');
    const summary = document.getElementById('purchase-payment-summary');
    const amountInput = document.getElementById('payable-payment-total');
    const supplierOutput = document.getElementById('selected-purchase-supplier');
    const totalOutput = document.getElementById('selected-purchase-total');
    const outstandingOutput = document.getElementById('selected-purchase-outstanding');
    if (!purchaseSelect || !summary || !amountInput) return;

    const rupiah = value => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 2
    }).format(Number(value || 0));

    const refreshPurchase = () => {
        const option = purchaseSelect.options[purchaseSelect.selectedIndex];
        if (!option || !option.value) {
            summary.hidden = true;
            amountInput.removeAttribute('max');
            return;
        }
        const outstanding = Number(option.dataset.outstanding || 0);
        summary.hidden = false;
        supplierOutput.textContent = option.dataset.supplier || '—';
        totalOutput.textContent = rupiah(option.dataset.total);
        outstandingOutput.textContent = rupiah(outstanding);
        amountInput.max = outstanding.toFixed(2);
    };

    purchaseSelect.addEventListener('change', refreshPurchase);
    refreshPurchase();
})();
</script>
@endsection
