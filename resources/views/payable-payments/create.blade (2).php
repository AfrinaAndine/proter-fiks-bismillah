
@extends('layouts.app', ['title' => 'Input Pembayaran Utang'])

@section('content')

<h1>Input Pembayaran Utang</h1>

<form
    class="panel form"
    method="post"
    action="{{ route('payable-payments.store') }}"
    novalidate
>
    @csrf

    <p>Kode pembayaran dibuat otomatis saat disimpan.</p>

    <label>
        Faktur Pembelian

        <select name="purchase_invoice_number" required>
            <option value="">Pilih faktur yang telah diverifikasi</option>

            @foreach($purchases as $purchase)
                <option
                    value="{{ $purchase->invoice_number }}"
                    @selected(old('purchase_invoice_number') == $purchase->invoice_number)
                >
                    {{ $purchase->invoice_number }}
                    — Sisa utang Rp {{ number_format($purchase->outstanding, 2, ',', '.') }}
                </option>
            @endforeach
        </select>

        @error('purchase_invoice_number')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        @if($purchases->isEmpty())
            <small>Tidak ada saldo utang yang dapat dibayar saat ini.</small>
        @endif
    </label>

    <label>
        Tanggal

        <input
            type="date"
            lang="id"
            name="transaction_date"
            value="{{ old('transaction_date', now()->toDateString()) }}"
            required
        >

        @error('transaction_date')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </label>

    <label>
        Nominal

        <input
            type="number"
            step="0.01"
            name="total"
            value="{{ old('total') }}"
            required
        >

        <small>
            Nominal tidak boleh melebihi sisa utang faktur pembelian yang dipilih.
            Pembayaran dapat dilakukan sebagian maupun seluruhnya.
            Gunakan koma untuk angka desimal.
        </small>

        @error('total')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </label>

    <button type="submit">Simpan pengajuan</button>

</form>

@endsection
