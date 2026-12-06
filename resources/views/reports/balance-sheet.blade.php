
@extends('layouts.app', ['title' => 'Laporan Posisi Keuangan'])

@section('content')

{{-- Header Laporan --}}
<div class="toolbar">
    <div>
        <h1>Laporan Posisi Keuangan (Neraca)</h1>
        <p>Saldo aset, liabilitas, dan ekuitas berdasarkan jurnal umum sampai tanggal laporan.</p>
    </div>
</div>

{{-- Filter Tanggal --}}
<form class="panel filter-form journal-filter" method="GET" action="{{ route('reports.balance-sheet') }}">
    <label>
        Per tanggal
        <input
            type="date"
            lang="id"
            name="as_of"
            value="{{ $asOf }}"
            required
        >
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>

        <a
            class="button button-outline"
            href="{{ route('reports.balance-sheet') }}"
        >
            Reset
        </a>
    </div>
</form>

{{-- Pemberitahuan jika belum ada jurnal sampai tanggal laporan --}}
@if(! $hasJournalUntilAsOf)
    <div class="notice error-notice">
        Belum ada jurnal terverifikasi sampai {{ \Illuminate\Support\Carbon::parse($asOf)->translatedFormat('d F Y') }}, jadi semua saldo masih 0.
        @if($firstJournalDate)
            Jurnal pertama tercatat tanggal <strong>{{ \Illuminate\Support\Carbon::parse($firstJournalDate)->translatedFormat('d F Y') }}</strong>. Pilih tanggal itu atau sesudahnya, atau input transaksi dengan tanggal transaksi sebelum {{ \Illuminate\Support\Carbon::parse($asOf)->translatedFormat('d F Y') }}.
        @else
            Belum ada transaksi yang diverifikasi sama sekali.
        @endif
        Neraca memakai <strong>tanggal transaksi</strong>, dan transaksi baru masuk setelah diverifikasi.
    </div>
@endif

{{-- Isi Laporan Posisi Keuangan --}}
<section class="panel">

    {{-- Identitas Laporan --}}
    <div class="report-heading" style="text-align:center">
        <h2>PT Inti Sukses Sumatera</h2>
        <h3>Laporan Posisi Keuangan</h3>
        <p>
            Per
            {{ \Illuminate\Support\Carbon::parse($asOf)->translatedFormat('d F Y') }}
        </p>
    </div>

    <div class="table-responsive">
        <table class="balance-sheet-table">

            <thead>
                <tr>
                    <th rowspan="2">Nama Akun</th>
                    <th colspan="2">Nominal (Rp)</th>
                </tr>
                <tr>
                    <th>Debit</th>
                    <th>Kredit</th>
                </tr>
            </thead>

            <tbody>

                {{-- ASET --}}
                <tr class="report-section-row">
                    <th colspan="3">ASET</th>
                </tr>

                @php
                    $assetGroups = $assets->groupBy(
                        fn ($row) => $row->account_group ?: 'Aset Lainnya'
                    );
                @endphp

                @foreach($assetGroups as $group => $rows)
                    <tr>
                        <th colspan="3">{{ strtoupper($group) }}</th>
                    </tr>

                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->code }} — {{ $row->name }}</td>

                            <td>
                                {{ $row->balance > 0
                                    ? number_format($row->balance, 2, ',', '.')
                                    : '—' }}
                            </td>

                            <td>—</td>
                        </tr>
                    @endforeach
                @endforeach

                @foreach($contraAssets as $row)
                    <tr>
                        <td>
                            {{ $row->code }} — {{ $row->name }}
                            (Pengurang Aset)
                        </td>

                        <td>
                            ({{ number_format($row->balance, 2, ',', '.') }})
                        </td>

                        <td>—</td>
                    </tr>
                @endforeach

                <tr class="report-total-row">
                    <th>TOTAL ASET</th>
                    <th>{{ number_format($totalAssets, 2, ',', '.') }}</th>
                    <th>—</th>
                </tr>

                {{-- LIABILITAS --}}
                <tr class="report-section-row">
                    <th colspan="3">LIABILITAS</th>
                </tr>

                @php
                    $liabilityGroups = $liabilities->groupBy(
                        fn ($row) => $row->account_group ?: 'Liabilitas Lainnya'
                    );
                @endphp

                @foreach($liabilityGroups as $group => $rows)
                    <tr>
                        <th colspan="3">{{ strtoupper($group) }}</th>
                    </tr>

                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->code }} — {{ $row->name }}</td>

                            <td>—</td>

                            <td>
                                {{ number_format($row->balance, 2, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach

                <tr class="report-total-row">
                    <th>TOTAL LIABILITAS</th>
                    <th>—</th>
                    <th>
                        {{ number_format($totalLiabilities, 2, ',', '.') }}
                    </th>
                </tr>

                {{-- EKUITAS --}}
                <tr class="report-section-row">
                    <th colspan="3">EKUITAS</th>
                </tr>

                @foreach($equity as $row)
                    <tr>
                        <td>{{ $row->code }} — {{ $row->name }}</td>

                        <td>—</td>

                        <td>
                            {{ number_format($row->balance, 2, ',', '.') }}
                        </td>
                    </tr>
                @endforeach

                @foreach($contraEquity as $row)
                    <tr>
                        <td>
                            {{ $row->code }} — {{ $row->name }}
                            (Pengurang Ekuitas)
                        </td>

                        <td>—</td>

                        <td>
                            ({{ number_format($row->balance, 2, ',', '.') }})
                        </td>
                    </tr>
                @endforeach

                <tr>
                    <td>
                        Laba (Rugi) Tahun Berjalan{{ $currentYearProfitIsBeforeTax ? ' (sebelum pajak)' : '' }}
                    </td>

                    <td>—</td>

                    <td>
                        {{ number_format($currentYearProfit, 2, ',', '.') }}
                    </td>
                </tr>

                <tr class="report-total-row">
                    <th>TOTAL EKUITAS</th>
                    <th>—</th>
                    <th>{{ number_format($totalEquity, 2, ',', '.') }}</th>
                </tr>

            </tbody>

            <tfoot>
                <tr>
                    <th>JUMLAH</th>
                    <th>{{ number_format($totalAssets, 2, ',', '.') }}</th>
                    <th>
                        {{ number_format($totalLiabilitiesAndEquity, 2, ',', '.') }}
                    </th>
                </tr>
            </tfoot>

        </table>
    </div>

    {{-- Pemeriksaan Keseimbangan Neraca --}}
    @if($isBalanced)
        <div class="notice">
            <strong>Neraca seimbang.</strong>
            Total aset sama dengan total liabilitas dan ekuitas berdasarkan
            jurnal yang tersedia.
        </div>
    @else
        <div class="notice error-notice">
            <strong>Neraca belum seimbang.</strong>
            Selisih Rp {{ number_format(abs($difference), 2, ',', '.') }}.
            Periksa jurnal, saldo awal, klasifikasi COA, dan saldo laba awal.
            Sistem tidak membuat jurnal penyeimbang otomatis.
        </div>
    @endif

    {{-- Rekonsiliasi Persediaan FIFO --}}
    @if(! $inventoryReconciled)
        <div class="notice error-notice">
            <strong>
                Persediaan FIFO belum direkonsiliasi dengan akun kontrol COA.
            </strong>

            Nilai layer FIFO saat ini Rp
            {{ number_format($fifoInventoryValue, 2, ',', '.') }},
            sedangkan saldo akun Persediaan pada buku besar Rp
            {{ number_format($inventoryControlBalance, 2, ',', '.') }}.

            Selisih Rp
            {{ number_format(abs($inventoryDifference), 2, ',', '.') }}.
            Periksa jurnal saldo awal persediaan dan jurnal transaksi terkait.
            Sistem tidak membuat jurnal penyeimbang otomatis.
        </div>
    @endif

    {{-- Catatan Laporan --}}
    <p class="muted-note">
        Laba tahun berjalan dihitung dari 1 Januari sampai tanggal laporan
        dengan asumsi tahun buku kalender. Klasifikasi lancar/tidak lancar
        mengikuti kelompok akun pada COA. Kelompok akun yang belum
        diklasifikasikan perlu diperbaiki oleh Owner di Master COA.

        @if($currentYearProfitIsBeforeTax)
            Akun dan jurnal pajak penghasilan belum tercatat pada periode ini,
            sehingga laba tahun berjalan masih sebelum pajak.
        @endif

        Saldo awal persediaan pada Master Data Barang membentuk layer FIFO;
        akun lawan saldo awal harus ditetapkan dan dicatat dalam jurnal saldo
        awal agar laporan posisi keuangan lengkap dan dapat direkonsiliasi.
    </p>

</section>

@endsection
