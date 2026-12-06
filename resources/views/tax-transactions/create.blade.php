
@extends('layouts.app', ['title' => 'Catat Transaksi Pajak'])

@php($rp = fn ($value) => 'Rp '.number_format((float) $value, 2, ',', '.'))
@php($rateText = rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ','))
@php($isPph25 = $type === \App\Models\TaxTransaction::TYPE_PPH25)

@section('content')

<style>
    /* Mengikuti tipografi halaman Pembayaran Hutang */
    .tax-page,
    .tax-page input,
    .tax-page select,
    .tax-page button,
    .tax-page textarea {
        font-family: inherit;
    }

    .tax-page {
        color: #344054;
        font-size: 15px;
    }

    .tax-page label {
        display: block;
        color: #344054;
        font-size: 15px;
        font-weight: 500;
        margin: 0;
        min-width: 0;
    }

    .tax-page input,
    .tax-page select {
        width: 100%;
        box-sizing: border-box;
        font-family: inherit;
        font-size: 15px;
        color: #344054;
    }

    /* Keterangan berwarna abu-abu */
    .tax-page small,
    .tax-page .muted,
    .tax-page .tax-help {
        color: #8490a3;
        font-size: 14px;
        font-weight: 400;
        line-height: 1.6;
    }

    .tax-page label small {
        display: block;
        margin-top: 6px;
    }

    /* Header dan tombol kembali */
    .tax-page-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .tax-page-toolbar .tax-back-button {
        margin-left: auto;
        white-space: nowrap;
        text-decoration: none;
    }

    /* Pilihan jenis pajak */
    .tax-type-panel {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Form dua kolom */
    .tax-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.2rem;
        align-items: start;
    }

    .tax-form-grid > label {
        width: 100%;
        min-width: 0;
    }

    /* Bagian pembayaran dari partial */
    .tax-form-grid > * {
        min-width: 0;
    }

    /* Tombol simpan */
    .tax-form-submit {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-start;
        margin-top: 4px;
    }

    /* Filter tahun */
    .tax-year-form {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 1rem;
        align-items: end;
    }

    .tax-year-form label {
        margin: 0;
    }

    .tax-year-form input {
        width: 100%;
        box-sizing: border-box;
    }

    @media (max-width: 768px) {
        .tax-form-grid {
            grid-template-columns: 1fr;
        }

        .tax-form-submit {
            grid-column: auto;
        }

        .tax-year-form {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="tax-page">

    {{-- Header --}}
    <div class="toolbar tax-page-toolbar">
        <div>
            <h1>Catat Transaksi Pajak</h1>
            <p class="tax-help">
                PPh 25 dibayar setiap bulan sebagai angsuran.
                Di akhir tahun, beban PPh Badan dikurangi total PPh 25,
                dan sisanya disetor sebagai PPh 29.
                Jurnal dibentuk setelah diverifikasi Owner.
            </p>
        </div>

        <a
            class="button tax-back-button"
            href="{{ route('tax-transactions.index') }}"
        >
            Kembali
        </a>
    </div>

    {{-- Pilihan Jenis Pajak --}}
    <div class="panel filter-form tax-type-panel">
        @foreach($types as $value => $label)
            <a
                class="button {{ $type === $value ? '' : 'button-outline' }}"
                href="{{ route('tax-transactions.create', [
                    'type' => $value,
                    'tax_year' => $year
                ]) }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- FORM PPH 25 --}}
    @if($isPph25)

        @if($prepaidAccounts->isEmpty())
            <div class="notice error-notice">
                Akun PPh 25 belum ada di Master COA. Tambahkan dulu lewat
                Master COA &rarr; Tambah Akun, misalnya
                "PPh 25 Dibayar di Muka": Kategori <strong>Aset</strong>,
                saldo normal debit, Kelompok Akun Aset Lancar.
                Nama akun harus memuat kata <strong>PPh</strong>.
            </div>
        @endif

        <form
            class="panel form tax-form"
            method="post"
            action="{{ route('tax-transactions.store') }}"
        >
            @csrf

            <input type="hidden" name="transaction_type" value="{{ $type }}">

            <div class="tax-form-grid">

                <label>Masa Pajak (bulan)
                    <input
                        type="month"
                        name="tax_month"
                        value="{{ old('tax_month', now()->subMonthNoOverflow()->format('Y-m')) }}"
                        required
                    >

                    @error('tax_month')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>Tanggal Bayar
                    <input
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', now()->toDateString()) }}"
                        required
                    >

                    @error('transaction_date')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>Nominal PPh 25
                    <input
                        type="number"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        value="{{ old('amount') }}"
                        required
                    >

                    <small>
                        Isi sesuai angsuran PPh 25 yang dibayar bulan itu.
                    </small>

                    @error('amount')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>Akun Debit (PPh 25 Dibayar di Muka)
                    <select name="prepaid_account_code" required>
                        <option value="">Pilih akun dari Master COA</option>

                        @foreach($prepaidAccounts as $account)
                            <option
                                value="{{ $account->code }}"
                                @selected(old(
                                    'prepaid_account_code',
                                    $prepaidAccounts->count() === 1 ? $account->code : null
                                ) === $account->code)
                            >
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>

                    <small>
                        Akun Kategori Aset yang namanya memuat "PPh".
                        Pakai akun yang sama setiap bulan.
                    </small>

                    @error('prepaid_account_code')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                @include('tax-transactions.partials.payment-fields', [
                    'hint' => 'Jurnal: Dr PPh 25 Dibayar di Muka · Cr Kas atau Bank.'
                ])

                <div class="tax-form-submit">
                    <button type="submit">
                        Simpan untuk Verifikasi Owner
                    </button>
                </div>

            </div>
        </form>

    @else

        {{-- FILTER TAHUN PAJAK --}}
        <form
            class="panel filter-form tax-year-form"
            method="get"
            action="{{ route('tax-transactions.create') }}"
        >
            <input type="hidden" name="type" value="{{ $type }}">

            <label>Tahun Pajak
                <input
                    type="number"
                    name="tax_year"
                    min="2000"
                    max="2100"
                    value="{{ $year }}"
                    required
                >
            </label>

            <button type="submit">Hitung</button>
        </form>

        {{-- RINGKASAN PAJAK --}}
        <div class="report-summary-grid">

            <div class="summary-card">
                <span>Laba sebelum pajak {{ $year }}</span>
                <strong>{{ $rp($profitBeforeTax) }}</strong>
            </div>

            <div class="summary-card">
                <span>Beban PPh Badan (otomatis)</span>
                <strong>{{ $rp($suggestedAmount) }}</strong>
            </div>

            <div class="summary-card">
                <span>PPh 25 sudah dibayar {{ $year }}</span>
                <strong>{{ $rp($pph25Paid) }}</strong>
            </div>

            <div class="summary-card">
                <span>PPh 29 yang harus disetor</span>
                <strong>{{ $rp($pph29Amount) }}</strong>
            </div>

        </div>

        @if($profitBeforeTax <= 0)
            <div class="notice error-notice">
                Tahun {{ $year }} belum ada laba (atau rugi),
                jadi tidak ada beban PPh Badan secara otomatis.
            </div>
        @endif

        @if($pph25Pending > 0)
            <div class="notice error-notice">
                Masih ada {{ $pph25Pending }} PPh 25 tahun {{ $year }}
                yang menunggu verifikasi Owner.
                Selesaikan dulu supaya angsurannya ikut dikurangkan.
            </div>
        @endif

        @if($pph25Paid > $suggestedAmount && $suggestedAmount > 0)
            <div class="notice error-notice">
                PPh 25 lebih besar dari beban PPh Badan (lebih bayar).
                Tidak ada PPh 29; sisa lebih bayar tetap tercatat
                di akun PPh 25 Dibayar di Muka.
            </div>
        @endif

        @if($expenseAccounts->isEmpty())
            <div class="notice error-notice">
                Akun beban pajak belum ada di Master COA.
                Tambahkan dulu lewat Master COA &rarr; Tambah Akun,
                misalnya "Beban Pajak Penghasilan":
                Kategori <strong>Beban</strong>, saldo normal debit,
                Kelompok Akun <strong>Beban Pajak Penghasilan</strong>.
            </div>
        @endif

        {{-- FORM PPH 29 --}}
        <form
            class="panel form tax-form"
            method="post"
            action="{{ route('tax-transactions.store') }}"
        >
            @csrf

            <input type="hidden" name="transaction_type" value="{{ $type }}">
            <input type="hidden" name="tax_year" value="{{ old('tax_year', $year) }}">

            @error('tax_year')
                <small class="error">{{ $message }}</small>
            @enderror

            <div class="tax-form-grid">

                <label>Tanggal Transaksi
                    <input
                        type="date"
                        name="transaction_date"
                        value="{{ old(
                            'transaction_date',
                            $year < now()->year ? $year.'-12-31' : now()->toDateString()
                        ) }}"
                        required
                    >

                    @error('transaction_date')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>Nominal Beban PPh Badan (setahun)
                    <input
                        type="number"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        value="{{ old('amount', $suggestedAmount > 0 ? $suggestedAmount : '') }}"
                        required
                    >

                    <small>
                        Otomatis {{ $rateText }}% × laba sebelum pajak.
                        Ubah jika ada koreksi fiskal.
                        PPh 29 = nominal ini − PPh 25 yang sudah dibayar.
                    </small>

                    @error('amount')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>Akun Debit (Beban Pajak Penghasilan)
                    <select name="debit_account_code" required>
                        <option value="">Pilih akun dari Master COA</option>

                        @foreach($expenseAccounts as $account)
                            <option
                                value="{{ $account->code }}"
                                @selected(old(
                                    'debit_account_code',
                                    $expenseAccounts->count() === 1 ? $account->code : null
                                ) === $account->code)
                            >
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>

                    <small>
                        Hanya akun Kategori Beban dengan Kelompok Akun
                        "Beban Pajak Penghasilan", supaya tampil sebagai pajak
                        di Laporan Laba Rugi.
                    </small>

                    @error('debit_account_code')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                @include('tax-transactions.partials.payment-fields', [
                    'hint' => 'Jurnal: Dr Beban Pajak Penghasilan · Cr PPh 25 Dibayar di Muka (total angsuran) · Cr Kas atau Bank (PPh 29).'
                ])

                <div class="tax-form-submit">
                    <button type="submit">
                        Simpan untuk Verifikasi Owner
                    </button>
                </div>

            </div>
        </form>

    @endif

</div>

@endsection
