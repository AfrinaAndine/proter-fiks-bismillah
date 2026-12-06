
@extends('layouts.app', ['title' => 'Buku Besar'])

@section('content')

{{-- Header Laporan --}}
<div class="toolbar">
    <div>
        <h1>Buku Besar</h1>
        <p>Posting per akun COA dengan saldo berjalan debit dan kredit, dihitung dari Jurnal Umum.</p>
    </div>
</div>

{{-- Filter Buku Besar --}}
<form class="panel filter-form journal-filter" method="GET" action="{{ route('reports.general-ledger') }}">

    <label>
        Akun COA
        <select name="account_code">
            <option value="">Semua Akun</option>

            @foreach($accounts as $option)
                <option
                    value="{{ $option->code }}"
                    @selected($selectedCode === $option->code)
                >
                    {{ $option->code }} — {{ $option->name }}
                </option>
            @endforeach
        </select>
    </label>

    <label>
        Dari tanggal
        <input
            type="date"
            lang="id"
            name="from"
            value="{{ $from }}"
            required
        >
    </label>

    <label>
        Sampai tanggal
        <input
            type="date"
            lang="id"
            name="to"
            value="{{ $to }}"
            required
        >
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>

        <a
            class="button button-outline"
            href="{{ route('reports.general-ledger') }}"
        >
            Reset
        </a>
    </div>

</form>

{{-- Identitas Laporan --}}
<div class="report-heading panel" style="text-align:center">
    <h2>Buku Besar Perusahaan Dagang</h2>
    <h3>PT Inti Sukses Sumatera</h3>

    <p>
        Periode
        {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('F Y') }}
        (
        {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}
        s.d.
        {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}
        )
    </p>
</div>

{{-- Daftar Buku Besar per Akun --}}
@forelse($ledgerBooks as $book)

    <section class="panel ledger-account-block">

        {{-- Informasi Akun --}}
        <div class="toolbar">
            <div>
                <h2>Nama Akun: {{ $book->account->name }}</h2>

                <p>
                    Kode Akun: {{ $book->account->code }}
                    · Saldo normal
                    {{ strtoupper($book->account->normal_balance) }}
                </p>
            </div>
        </div>

        {{-- Tabel Buku Besar --}}
        <div class="table-responsive">
            <table class="ledger-table">

                <thead>
                    <tr>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Keterangan</th>
                        <th rowspan="2">Ref</th>
                        <th rowspan="2">Debit (Rp)</th>
                        <th rowspan="2">Kredit (Rp)</th>
                        <th colspan="2">Saldo</th>
                    </tr>

                    <tr>
                        <th>Debit (Rp)</th>
                        <th>Kredit (Rp)</th>
                    </tr>
                </thead>

                <tbody>

                    {{-- Saldo Awal --}}
                    <tr class="report-opening-row">

                        <td>
                            {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}
                        </td>

                        <td>
                            <strong>Saldo Awal</strong>
                        </td>

                        <td>—</td>
                        <td>—</td>
                        <td>—</td>

                        <td>
                            {{ $book->opening_debit > 0
                                ? number_format($book->opening_debit, 2, ',', '.')
                                : '—' }}
                        </td>

                        <td>
                            {{ $book->opening_credit > 0
                                ? number_format($book->opening_credit, 2, ',', '.')
                                : '—' }}
                        </td>

                    </tr>

                    {{-- Mutasi Transaksi --}}
                    @forelse($book->entries as $row)

                        <tr>

                            <td>
                                {{ $row['entry']->entry_date->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $row['counterpart_names'] }}
                            </td>

                            <td>
                                {{ $row['counterpart_codes'] }}
                            </td>

                            <td>
                                {{ (float) $row['entry']->debit > 0
                                    ? number_format((float) $row['entry']->debit, 2, ',', '.')
                                    : '—' }}
                            </td>

                            <td>
                                {{ (float) $row['entry']->credit > 0
                                    ? number_format((float) $row['entry']->credit, 2, ',', '.')
                                    : '—' }}
                            </td>

                            <td>
                                {{ $row['balance_debit'] > 0
                                    ? number_format($row['balance_debit'], 2, ',', '.')
                                    : '—' }}
                            </td>

                            <td>
                                {{ $row['balance_credit'] > 0
                                    ? number_format($row['balance_credit'], 2, ',', '.')
                                    : '—' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                Tidak ada mutasi pada periode ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                {{-- Total Mutasi dan Saldo Akhir --}}
                <tfoot>
                    <tr>

                        <th colspan="3">Total Mutasi</th>

                        <th>
                            {{ number_format($book->period_debit, 2, ',', '.') }}
                        </th>

                        <th>
                            {{ number_format($book->period_credit, 2, ',', '.') }}
                        </th>

                        <th>
                            {{ $book->closing_debit > 0
                                ? number_format($book->closing_debit, 2, ',', '.')
                                : '—' }}
                        </th>

                        <th>
                            {{ $book->closing_credit > 0
                                ? number_format($book->closing_credit, 2, ',', '.')
                                : '—' }}
                        </th>

                    </tr>
                </tfoot>

            </table>
        </div>

    </section>

@empty

    <section class="panel">
        <p>
            Tidak ada akun yang memiliki saldo awal atau mutasi pada
            periode yang dipilih.
        </p>
    </section>

@endforelse

@endsection
