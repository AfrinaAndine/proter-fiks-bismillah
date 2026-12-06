@extends('layouts.app', ['title' => 'Catat Transaksi Pajak'])

@php($rp = fn ($value) => 'Rp '.number_format((float) $value, 2, ',', '.'))
@php($rateText = rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ','))
@php($isPph25 = $type === \App\Models\TaxTransaction::TYPE_PPH25)

@section('content')
<div class="toolbar">
    <div>
        <h1>Catat Transaksi Pajak</h1>
        <p>PPh 25 dibayar setiap bulan sebagai angsuran. Di akhir tahun, beban PPh Badan dikurangi total PPh 25, dan sisanya disetor sebagai PPh 29. Jurnal dibentuk setelah diverifikasi Owner.</p>
    </div>
    <a href="{{ route('tax-transactions.index') }}">Kembali</a>
</div>

<div class="panel filter-form">
    @foreach($types as $value => $label)
        <a class="button {{ $type === $value ? '' : 'button-outline' }}" href="{{ route('tax-transactions.create', ['type' => $value, 'tax_year' => $year]) }}">{{ $label }}</a>
    @endforeach
</div>

@if($isPph25)
    @if($prepaidAccounts->isEmpty())
        <div class="notice error-notice">
            Akun PPh 25 belum ada di Master COA. Tambahkan dulu lewat Master COA &rarr; Tambah Akun, misalnya "PPh 25 Dibayar di Muka": Kategori <strong>Aset</strong>, saldo normal debit, Kelompok Akun Aset Lancar. Nama akun harus memuat kata <strong>PPh</strong>.
        </div>
    @endif

    <form class="panel form" method="post" action="{{ route('tax-transactions.store') }}">
        @csrf
        <input type="hidden" name="transaction_type" value="{{ $type }}">
        <label>Masa Pajak (bulan)
            <input type="month" name="tax_month" value="{{ old('tax_month', now()->subMonthNoOverflow()->format('Y-m')) }}" required>
            @error('tax_month')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Tanggal Bayar
            <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
            @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Nominal PPh 25
            <input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required>
            <small class="muted">Isi sesuai angsuran PPh 25 yang dibayar bulan itu.</small>
            @error('amount')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Akun Debit (PPh 25 Dibayar di Muka)
            <select name="prepaid_account_code" required>
                <option value="">Pilih akun dari Master COA</option>
                @foreach($prepaidAccounts as $account)
                    <option value="{{ $account->code }}" @selected(old('prepaid_account_code', $prepaidAccounts->count() === 1 ? $account->code : null) === $account->code)>{{ $account->code }} - {{ $account->name }}</option>
                @endforeach
            </select>
            <small class="muted">Akun Kategori Aset yang namanya memuat "PPh". Pakai akun yang sama setiap bulan.</small>
            @error('prepaid_account_code')<small class="error">{{ $message }}</small>@enderror
        </label>
        @include('tax-transactions.partials.payment-fields', ['hint' => 'Jurnal: Dr PPh 25 Dibayar di Muka · Cr Kas atau Bank.'])
        <button type="submit">Simpan untuk Verifikasi Owner</button>
    </form>
@else
    <form class="panel filter-form" method="get" action="{{ route('tax-transactions.create') }}">
        <input type="hidden" name="type" value="{{ $type }}">
        <label>Tahun pajak<input type="number" name="tax_year" min="2000" max="2100" value="{{ $year }}" required></label>
        <button type="submit">Hitung</button>
    </form>

    <div class="report-summary-grid">
        <div class="summary-card"><span>Laba sebelum pajak {{ $year }}</span><strong>{{ $rp($profitBeforeTax) }}</strong></div>
        <div class="summary-card"><span>Beban PPh Badan (otomatis)</span><strong>{{ $rp($suggestedAmount) }}</strong></div>
        <div class="summary-card"><span>PPh 25 sudah dibayar {{ $year }}</span><strong>{{ $rp($pph25Paid) }}</strong></div>
        <div class="summary-card"><span>PPh 29 yang harus disetor</span><strong>{{ $rp($pph29Amount) }}</strong></div>
    </div>
    @if($profitBeforeTax <= 0)
        <div class="notice error-notice">Tahun {{ $year }} belum ada laba (atau rugi), jadi tidak ada beban PPh Badan secara otomatis.</div>
    @endif
    @if($pph25Pending > 0)
        <div class="notice error-notice">Masih ada {{ $pph25Pending }} PPh 25 tahun {{ $year }} yang menunggu verifikasi Owner. Selesaikan dulu supaya angsurannya ikut dikurangkan.</div>
    @endif
    @if($pph25Paid > $suggestedAmount && $suggestedAmount > 0)
        <div class="notice error-notice">PPh 25 lebih besar dari beban PPh Badan (lebih bayar). Tidak ada PPh 29; sisa lebih bayar tetap tercatat di akun PPh 25 Dibayar di Muka.</div>
    @endif
    @if($expenseAccounts->isEmpty())
        <div class="notice error-notice">
            Akun beban pajak belum ada di Master COA. Tambahkan dulu lewat Master COA &rarr; Tambah Akun, misalnya "Beban Pajak Penghasilan": Kategori <strong>Beban</strong>, saldo normal debit, Kelompok Akun <strong>Beban Pajak Penghasilan</strong>.
        </div>
    @endif

    <form class="panel form" method="post" action="{{ route('tax-transactions.store') }}">
        @csrf
        <input type="hidden" name="transaction_type" value="{{ $type }}">
        <input type="hidden" name="tax_year" value="{{ old('tax_year', $year) }}">
        @error('tax_year')<small class="error">{{ $message }}</small>@enderror
        <label>Tanggal Transaksi
            <input type="date" name="transaction_date" value="{{ old('transaction_date', $year < now()->year ? $year.'-12-31' : now()->toDateString()) }}" required>
            @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Nominal Beban PPh Badan (setahun)
            <input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount', $suggestedAmount > 0 ? $suggestedAmount : '') }}" required>
            <small class="muted">Otomatis {{ $rateText }}% × laba sebelum pajak. Ubah jika ada koreksi fiskal. PPh 29 = nominal ini − PPh 25 yang sudah dibayar.</small>
            @error('amount')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Akun Debit (Beban Pajak Penghasilan)
            <select name="debit_account_code" required>
                <option value="">Pilih akun dari Master COA</option>
                @foreach($expenseAccounts as $account)
                    <option value="{{ $account->code }}" @selected(old('debit_account_code', $expenseAccounts->count() === 1 ? $account->code : null) === $account->code)>{{ $account->code }} - {{ $account->name }}</option>
                @endforeach
            </select>
            <small class="muted">Hanya akun Kategori Beban dengan Kelompok Akun "Beban Pajak Penghasilan", supaya tampil sebagai pajak di Laporan Laba Rugi.</small>
            @error('debit_account_code')<small class="error">{{ $message }}</small>@enderror
        </label>
        @include('tax-transactions.partials.payment-fields', ['hint' => 'Jurnal: Dr Beban Pajak Penghasilan · Cr PPh 25 Dibayar di Muka (total angsuran) · Cr Kas atau Bank (PPh 29).'])
        <button type="submit">Simpan untuk Verifikasi Owner</button>
    </form>
@endif
@endsection
