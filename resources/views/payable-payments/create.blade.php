
@extends('layouts.app', ['title' => 'Input Pembayaran Hutang'])

@section('content')

<style>
    /* Form dua kolom */
    #payable-payment-form .payment-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.2rem;
        align-items: start;
    }

    #payable-payment-form .payment-form-grid > label {
        display: block;
        width: 100%;
        min-width: 0;
        margin: 0;
    }

    /* Input dan select mengikuti lebar kolom */
    #payable-payment-form input,
    #payable-payment-form select {
        width: 100%;
        box-sizing: border-box;
    }

    /* Informasi nomor pembayaran */
    #payable-payment-form .notice {
        margin-bottom: 18px;
    }

    /* Ringkasan faktur */
    #payable-payment-form .purchase-payment-summary {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        padding: 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }

    #payable-payment-form .purchase-payment-summary > div {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    #payable-payment-form .detail-label {
        color: #718096;
        font-size: 13px;
    }

    /* Informasi bantuan */
    #payable-payment-form .field-hint {
        display: block;
        margin-top: 6px;
    }

    /* Pesan validasi */
    #payable-payment-form .error {
        display: block;
        margin-top: 6px;
        color: #dc2626;
        font-size: 13px;
    }

    #payable-payment-form .is-invalid {
        border-color: #dc2626 !important;
    }

    /* Tampilan responsif */
    @media (max-width: 768px) {
        #payable-payment-form .payment-form-grid {
            grid-template-columns: 1fr;
        }

        #payable-payment-form .purchase-payment-summary {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="toolbar">
    <div>
        <h1>Input Pembayaran Hutang</h1>
        <p>Catat pembayaran untuk satu faktur pembelian kredit yang sudah disetujui.</p>
    </div>

    <a class="button button-outline" href="{{ route('payable-payments.index') }}">
        Kembali
    </a>
</div>

<form
    class="panel form"
    method="post"
    action="{{ route('payable-payments.store') }}"
    id="payable-payment-form"
    novalidate
>
    @csrf

    {{-- Informasi nomor pembayaran --}}
    <section class="notice">
        <strong>Nomor pembayaran dibuat otomatis.</strong>
        <div>
            Sistem akan membuat nomor dengan awalan PH- setelah pembayaran disimpan.
            Nomor tidak perlu diketik atau dipilih secara manual.
        </div>
    </section>

    <div class="payment-form-grid">

        {{-- Faktur Pembelian --}}
        <label>Faktur Pembelian yang Dibayar
            <select
                name="purchase_invoice_number"
                id="purchase-invoice-select"
                required
                class="@error('purchase_invoice_number') is-invalid @enderror"
            >
                <option value="">Pilih faktur pembelian kredit</option>

                @foreach($purchases as $purchase)
                    <option
                        value="{{ $purchase->invoice_number }}"
                        data-outstanding="{{ number_format((float) $purchase->outstanding, 2, '.', '') }}"
                        data-total="{{ number_format((float) $purchase->total, 2, '.', '') }}"
                        data-supplier="{{ $purchase->supplier?->name ?? '—' }}"
                        @selected(old('purchase_invoice_number') === $purchase->invoice_number)
                    >
                        {{ $purchase->invoice_number }}
                        — {{ $purchase->supplier?->name ?? 'Supplier tidak tersedia' }}
                        — Sisa utang Rp {{ number_format((float) $purchase->outstanding, 2, ',', '.') }}
                    </option>
                @endforeach
            </select>

            <small class="field-hint">
                Pembayaran harus dihubungkan dengan faktur pembelian tertentu.
                Hanya pembelian kredit yang sudah disetujui dan masih memiliki
                saldo utang yang dapat dipilih.
            </small>

            @if($purchases->isEmpty())
                <small class="error">
                    Tidak ada faktur pembelian kredit dengan saldo utang yang dapat dibayar.
                </small>
            @endif

            @error('purchase_invoice_number')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- Tanggal Pembayaran --}}
        <label>Tanggal Pembayaran
            <input
                type="date"
                lang="id"
                name="transaction_date"
                value="{{ old('transaction_date', now()->toDateString()) }}"
                max="{{ now()->toDateString() }}"
                required
                class="@error('transaction_date') is-invalid @enderror"
            >

            @error('transaction_date')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- Ringkasan Faktur --}}
        <div id="purchase-payment-summary" class="purchase-payment-summary" hidden>
            <div>
                <span class="detail-label">Supplier</span>
                <strong id="selected-purchase-supplier">—</strong>
            </div>

            <div>
                <span class="detail-label">Total Faktur Pembelian</span>
                <strong id="selected-purchase-total">—</strong>
            </div>

            <div>
                <span class="detail-label">Sisa Utang yang Dapat Dibayar</span>
                <strong id="selected-purchase-outstanding">—</strong>
            </div>
        </div>

        {{-- Sumber Dana --}}
        <label>Sumber Dana
            <select
                name="payment_method"
                required
                class="@error('payment_method') is-invalid @enderror"
            >
                <option value="">Pilih sumber dana</option>

                @foreach($paymentMethods as $method)
                    <option
                        value="{{ $method->condition_key }}"
                        @selected(old('payment_method', 'cash') === $method->condition_key)
                    >
                        {{ $method->account_code }} — {{ $method->account_name }}
                    </option>
                @endforeach
            </select>

            @if($paymentMethods->isEmpty())
                <small class="error">
                    Akun Kas/Bank belum tersedia atau belum aktif pada Master COA.
                </small>
            @endif

            @error('payment_method')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- Nominal Pembayaran --}}
        <label>Nominal Pembayaran
            <input
                type="text"
                id="payable-payment-display"
                inputmode="decimal"
                autocomplete="off"
                placeholder="Contoh: 1.500.000,50"
                value="{{ old('total') }}"
                required
                class="@error('total') is-invalid @enderror"
            >

            <input
                type="hidden"
                id="payable-payment-total"
                name="total"
                value="{{ old('total') }}"
            >

            <small class="field-hint">
                Nominal tidak boleh melebihi sisa utang faktur pembelian yang dipilih.
                Pembayaran dapat dilakukan sebagian maupun seluruhnya.
                Gunakan koma untuk angka desimal.
            </small>

            @error('total')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

    </div>

    <button
        type="submit"
        @disabled($purchases->isEmpty() || $paymentMethods->isEmpty())
    >
        Simpan Pembayaran Hutang
    </button>

</form>

<script>
(() => {
    const form = document.getElementById('payable-payment-form');

    const purchaseSelect = document.getElementById('purchase-invoice-select');
    const summary = document.getElementById('purchase-payment-summary');

    const amountDisplay = document.getElementById('payable-payment-display');
    const amountInput = document.getElementById('payable-payment-total');

    const supplierOutput = document.getElementById('selected-purchase-supplier');
    const totalOutput = document.getElementById('selected-purchase-total');
    const outstandingOutput = document.getElementById('selected-purchase-outstanding');

    if (!form || !purchaseSelect || !amountDisplay || !amountInput) {
        return;
    }

    const rupiah = (value) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(Number(value || 0));

    /*
     * Mengubah angka menjadi format Indonesia.
     * Contoh: 1500000.50 menjadi 1.500.000,50.
     * Tanda minus tetap dipertahankan agar nilai negatif
     * tidak berubah menjadi nilai positif.
     */
    function formatNumber(value) {
        const negative = value.startsWith('-');
        value = value.replace(/-/g, '');

        const parts = value.split(',');

        let integerPart = parts[0].replace(/\D/g, '');
        const decimalPart = (parts[1] || '').replace(/\D/g, '').slice(0, 2);

        if (!integerPart && !decimalPart) {
            return negative ? '-' : '';
        }

        integerPart = integerPart.replace(/^0+(?=\d)/, '');

        const formattedInteger = integerPart.replace(
            /\B(?=(\d{3})+(?!\d))/g,
            '.'
        );

        const result = parts.length > 1
            ? formattedInteger + ',' + decimalPart
            : formattedInteger;

        return (negative ? '-' : '') + result;
    }

    /*
     * Mengubah format Indonesia menjadi angka standar
     * untuk dikirim ke Laravel.
     */
    function toStandardNumber(value) {
        const cleaned = value
            .replace(/\./g, '')
            .replace(',', '.');

        if (!cleaned || cleaned === '.' || cleaned === '-') {
            return '';
        }

        return cleaned;
    }

    /*
     * Membaca nilai awal dari old('total').
     */
    function normalizeInitialValue(value) {
        if (!value) return '';

        const initial = String(value).trim();

        if (initial.includes(',')) {
            return formatNumber(initial);
        }

        if (/^-?\d+\.\d{1,2}$/.test(initial)) {
            const parts = initial.split('.');
            return formatNumber(parts[0] + ',' + parts[1]);
        }

        return formatNumber(initial);
    }

    amountDisplay.value = normalizeInitialValue(amountDisplay.value);

    amountInput.value = toStandardNumber(amountDisplay.value);

    /*
     * Format otomatis ketika pengguna mengetik.
     * Huruf tidak diterima dan tanda minus tetap dipertahankan.
     */
    amountDisplay.addEventListener('input', () => {
        const start = amountDisplay.selectionStart;
        const previousLength = amountDisplay.value.length;

        const negative = amountDisplay.value.trim().startsWith('-');

        let value = amountDisplay.value.replace(/[^\d,]/g, '');

        const commaIndex = value.indexOf(',');

        if (commaIndex !== -1) {
            value =
                value.slice(0, commaIndex + 1) +
                value.slice(commaIndex + 1).replace(/,/g, '');
        }

        const formatted = formatNumber(
            (negative ? '-' : '') + value
        );

        amountDisplay.value = formatted;
        amountInput.value = toStandardNumber(formatted);

        const difference = formatted.length - previousLength;
        const newPosition = Math.max(0, start + difference);

        amountDisplay.setSelectionRange(
            newPosition,
            newPosition
        );
    });

    /*
     * Ringkasan faktur pembelian.
     */
    const refreshPurchase = () => {
        const option = purchaseSelect.options[purchaseSelect.selectedIndex];

        if (!option || !option.value) {
            summary.hidden = true;
            return;
        }

        const outstanding = Number(option.dataset.outstanding || 0);

        summary.hidden = false;

        supplierOutput.textContent =
            option.dataset.supplier || '—';

        totalOutput.textContent =
            rupiah(option.dataset.total);

        outstandingOutput.textContent =
            rupiah(outstanding);
    };

    purchaseSelect.addEventListener('change', refreshPurchase);

    refreshPurchase();

    /*
     * Pastikan hidden input terisi sebelum dikirim.
     * Validasi nominal dilakukan oleh Laravel.
     * Nominal 0, negatif, maupun melebihi sisa utang
     * tetap diteruskan ke server.
     */
    form.addEventListener('submit', () => {
        amountInput.value = toStandardNumber(amountDisplay.value);
    });

})();
</script>

@endsection
