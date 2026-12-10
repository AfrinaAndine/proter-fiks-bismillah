
@extends('layouts.app', ['title' => 'Input Pembayaran Piutang'])

@section('content')

<style>
    /* Form dua kolom */
    #receivable-payment-form .payment-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 24px;
        align-items: start;
    }

    #receivable-payment-form .payment-form-grid > label {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
        margin: 0;
    }

    #receivable-payment-form .payment-form-grid > label input,
    #receivable-payment-form .payment-form-grid > label select {
        width: 100%;
        box-sizing: border-box;
        margin: 0 !important;
    }

    #receivable-payment-form .payment-form-grid small {
        margin-top: -4px;
    }

    #receivable-payment-form .payment-form-actions {
        margin-top: 24px;
    }

    @media (max-width: 768px) {
        #receivable-payment-form .payment-form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="toolbar">
    <div>
        <h1>Input Pembayaran Piutang</h1>

        <p>
            Admin Piutang mencatat pembayaran berdasarkan penjualan kredit
            yang telah disetujui.
        </p>
    </div>

    <a class="button" href="{{ route('receivable-payments.index') }}">
        Kembali
    </a>
</div>

<form
    id="receivable-payment-form"
    class="panel form"
    method="post"
    action="{{ route('receivable-payments.store') }}"
>
    @csrf

    <div class="payment-form-grid">

        <label>
            Penjualan Kredit

            <select name="sale_id" required>
                <option value="">Pilih penjualan</option>

                @foreach($sales as $sale)
                    <option
                        value="{{ $sale->id }}"
                        @selected(old('sale_id') == $sale->id)
                    >
                        {{ $sale->id }}
                        —
                        {{ $sale->customer->name }}
                        —
                        Sisa piutang Rp
                        {{ number_format($sale->outstanding, 2, ',', '.') }}
                    </option>
                @endforeach
            </select>

            @if($sales->isEmpty())
                <small>
                    Tidak ada saldo piutang yang dapat diterima saat ini.
                </small>
            @endif

            @error('sale_id')
                <small style="color: #dc2626;">
                    {{ $message }}
                </small>
            @enderror
        </label>

        <label>
            Tanggal Pembayaran

            <input
                type="date"
                lang="id"
                name="transaction_date"
                value="{{ old('transaction_date', now()->toDateString()) }}"
                max="{{ now()->toDateString() }}"
                required
            >

            @error('transaction_date')
                <small style="color: #dc2626;">
                    {{ $message }}
                </small>
            @enderror
        </label>

        <label>
            Nominal Pembayaran (Rp)

            <input
                type="text"
                id="payment-total"
                name="total"
                inputmode="decimal"
                autocomplete="off"
                placeholder="Contoh: 1.500.000,50"
                value="{{ old('total') }}"
                required
            >

            @error('total')
                <small style="color: #dc2626;">
                    {{ $message }}
                </small>
            @enderror
        </label>

    </div>

    <div class="payment-form-actions">
        <button type="submit">
            Kirim untuk Verifikasi
        </button>
    </div>

</form>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('receivable-payment-form');
    const nominalInput = document.getElementById('payment-total');

    /*
    |--------------------------------------------------------------------------
    | FORMAT NOMINAL INDONESIA
    |--------------------------------------------------------------------------
    | 1000       = 1.000
    | 1500000    = 1.500.000
    | 1500000,50 = 1.500.000,50
    */

    function formatNominal(value) {
        let text = String(value ?? '').replace(/[^\d,]/g, '');

        const parts = text.split(',');

        let integerPart = parts[0] || '';

        const hasDecimal = parts.length > 1;

        const decimalPart = hasDecimal
            ? parts.slice(1).join('').slice(0, 2)
            : '';

        integerPart = integerPart.replace(
            /\B(?=(\d{3})+(?!\d))/g,
            '.'
        );

        if (hasDecimal) {
            return integerPart + ',' + decimalPart;
        }

        return integerPart;
    }

    function parseNominal(value) {
        let text = String(value ?? '').trim();

        if (!text) return '';

        text = text.replace(/\./g, '');
        text = text.replace(',', '.');

        return text;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT OTOMATIS SAAT DIKETIK
    |--------------------------------------------------------------------------
    */

    nominalInput.addEventListener('input', function () {

        const cursorPosition = this.selectionStart ?? this.value.length;
        const oldValue = this.value;

        const formatted = formatNominal(oldValue);

        const beforeCursor = oldValue.slice(0, cursorPosition);

        const significantBeforeCursor =
            beforeCursor.replace(/[^\d,]/g, '').length;

        this.value = formatted;

        let newPosition = 0;
        let count = 0;

        while (
            newPosition < formatted.length &&
            count < significantBeforeCursor
        ) {
            if (/[\d,]/.test(formatted[newPosition])) {
                count++;
            }

            newPosition++;
        }

        this.setSelectionRange(newPosition, newPosition);
    });

    /*
    |--------------------------------------------------------------------------
    | FORMAT NILAI LAMA DARI VALIDASI
    |--------------------------------------------------------------------------
    */

    if (nominalInput.value) {

        const initialValue = nominalInput.value.trim();

        if (/^\d+(\.\d{1,2})?$/.test(initialValue)) {

            const parts = initialValue.split('.');

            const integerPart = parts[0];

            const decimalPart = parts.length > 1
                ? ',' + parts[1]
                : '';

            nominalInput.value = formatNominal(
                integerPart + decimalPart
            );

        } else {
            nominalInput.value = formatNominal(initialValue);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALISASI SEBELUM DIKIRIM KE LARAVEL
    |--------------------------------------------------------------------------
    | 1.500.000,50 menjadi 1500000.50
    */

    form.addEventListener('submit', function (event) {

        const normalizedValue = parseNominal(nominalInput.value);
        const numericValue = Number(normalizedValue);

        if (
            normalizedValue === '' ||
            !Number.isFinite(numericValue) ||
            numericValue <= 0
        ) {
            event.preventDefault();

            nominalInput.setCustomValidity(
                'Nominal pembayaran harus lebih besar dari 0.'
            );

            nominalInput.reportValidity();

            return;
        }

        nominalInput.setCustomValidity('');
        nominalInput.value = normalizedValue;
    });

    nominalInput.addEventListener('input', function () {
        this.setCustomValidity('');
    });

});
</script>

@endsection
