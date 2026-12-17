
@extends('layouts.app', ['title' => 'Laporan Posisi Keuangan'])

@php
    $rp = function ($value) {
        $value = (float) $value;
        if (abs($value) < 0.005) return '0,00';
        return $value < 0
            ? '(' . number_format(abs($value), 2, ',', '.') . ')'
            : number_format($value, 2, ',', '.');
    };

    $assetRows = $assets->map(fn ($row) => (object) array_merge(
        (array) $row,
        [
            'amount' => $row->balance,
            'opening_amount' => $row->opening_balance,
            'is_contra' => false
        ]
    ))
    ->concat($contraAssets->map(fn ($row) => (object) array_merge(
        (array) $row,
        [
            'amount' => -$row->balance,
            'opening_amount' => -$row->opening_balance,
            'is_contra' => true
        ]
    )))
    ->sortBy('code')->values();

    $assetGroupOrder = [
        'Aset Lancar' => 1,
        'Aset Tidak Lancar' => 2
    ];

    $assetGroups = $assetRows->groupBy(
        fn ($row) => $row->account_group ?: 'Aset Lainnya'
    )->sortBy(
        fn ($rows, $group) => $assetGroupOrder[$group] ?? 9
    );

    $liabilityGroupOrder = [
        'Liabilitas Jangka Pendek' => 1,
        'Liabilitas Jangka Panjang' => 2
    ];

    $liabilityGroups = $liabilities->groupBy(
        fn ($row) => $row->account_group ?: 'Liabilitas Lainnya'
    )->sortBy(
        fn ($rows, $group) => $liabilityGroupOrder[$group] ?? 9
    );

    $equityRows = $equity->map(fn ($row) => (object) array_merge(
        (array) $row,
        [
            'amount' => $row->balance,
            'opening_amount' => $row->opening_balance,
            'is_contra' => false
        ]
    ))
    ->concat($contraEquity->map(fn ($row) => (object) array_merge(
        (array) $row,
        [
            'amount' => -$row->balance,
            'opening_amount' => -$row->opening_balance,
            'is_contra' => true
        ]
    )))
    ->sortBy('code')->values();
@endphp

@section('content')
<div class="toolbar financial-report-toolbar">
    <div>
        <h1>Laporan Posisi Keuangan (Neraca Komparatif)</h1>
        <p>
            Membandingkan posisi saldo sebelum periode dan pada akhir periode berdasarkan jurnal umum.
        </p>
    </div>
    <button type="button" onclick="window.print()">
        Cetak / Simpan PDF
    </button>
</div>

<form
    class="panel filter-form financial-report-filter balance-sheet-filter"
    method="get"
    id="balance-sheet-filter-form"
>
    <label for="balance-sheet-from">
        Dari tanggal
        <input
            id="balance-sheet-from"
            type="date"
            name="from"
            value="{{ $displayFrom }}"
            required
        >
    </label>

    <label for="balance-sheet-to">
        Sampai tanggal
        <input
            id="balance-sheet-to"
            type="date"
            name="to"
            value="{{ $displayTo }}"
            required
        >
    </label>

    <div class="balance-sheet-filter-actions">
        <button class="balance-sheet-submit" type="submit">
            Tampilkan
        </button>

        <a
            class="balance-sheet-reset"
            href="{{ route('reports.balance-sheet', ['reset' => 1]) }}"
        >
            Reset
        </a>
    </div>
</form>

@if(! $hasJournalInPeriod)
    <div class="notice">
        <strong>
            Tidak ada transaksi terverifikasi pada periode yang dipilih.
        </strong>

        Periode
        {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d F Y') }}
        sampai
        {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d F Y') }}
        tidak memiliki jurnal.

        Saldo akhir tetap menampilkan posisi kumulatif yang dibawa dari periode sebelumnya,
        bukan otomatis menjadi nol.

        @if($lastJournalBeforePeriod)
            <br>
            Jurnal terakhir sebelum periode ini tercatat pada
            <strong>
                {{ \Illuminate\Support\Carbon::parse($lastJournalBeforePeriod)->translatedFormat('d F Y') }}
            </strong>.
        @else
            <br>
            Belum ada jurnal sebelum maupun selama periode yang dipilih.
        @endif
    </div>
@endif

<section class="panel financial-report-sheet">
    <div class="report-heading" style="text-align:center">
        <h2>PT Inti Sukses Sumatera</h2>
        <h3>Laporan Posisi Keuangan (Neraca Komparatif)</h3>
        <p>
            Periode
            {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d F Y') }}
            –
            {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d F Y') }}
        </p>
        <p>(Dalam Rupiah)</p>
    </div>

    <div class="table-responsive">
        <table class="balance-sheet-table">
            <thead>
                <tr>
                    <th>Uraian</th>
                    <th>
                        Saldo Awal (Rp)
                        <br>
                        <small>
                            Per {{ \Illuminate\Support\Carbon::parse($openingDate)->translatedFormat('d/m/Y') }}
                        </small>
                    </th>
                    <th>
                        Saldo Akhir (Rp)
                        <br>
                        <small>
                            Per {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d/m/Y') }}
                        </small>
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr class="report-section-row">
                    <th colspan="3">ASET</th>
                </tr>

                @forelse($assetGroups as $group => $rows)
                    <tr class="report-group-row">
                        <th colspan="3">{{ $group }}</th>
                    </tr>

                    @foreach($rows as $row)
                        <tr>
                            <td class="report-indent">
                                {{ $row->code }} — {{ $row->name }}
                            </td>
                            <td>{{ $rp($row->opening_amount) }}</td>
                            <td>{{ $rp($row->amount) }}</td>
                        </tr>
                    @endforeach

                    <tr class="report-total-row">
                        <th>Total {{ $group }}</th>
                        <th>{{ $rp($rows->sum('opening_amount')) }}</th>
                        <th>{{ $rp($rows->sum('amount')) }}</th>
                    </tr>
                @empty
                    <tr>
                        <td class="report-indent" colspan="3">
                            Belum ada saldo aset.
                        </td>
                    </tr>
                @endforelse

                <tr class="report-total-row report-grand-row">
                    <th>TOTAL ASET</th>
                    <th>{{ $rp($openingTotals['total_assets']) }}</th>
                    <th>{{ $rp($totalAssets) }}</th>
                </tr>

                <tr class="report-section-row">
                    <th colspan="3">LIABILITAS</th>
                </tr>

                @forelse($liabilityGroups as $group => $rows)
                    <tr class="report-group-row">
                        <th colspan="3">{{ $group }}</th>
                    </tr>

                    @foreach($rows as $row)
                        <tr>
                            <td class="report-indent">
                                {{ $row->code }} — {{ $row->name }}
                            </td>
                            <td>{{ $rp($row->opening_balance) }}</td>
                            <td>{{ $rp($row->balance) }}</td>
                        </tr>
                    @endforeach

                    <tr class="report-total-row">
                        <th>Total {{ $group }}</th>
                        <th>{{ $rp($rows->sum('opening_balance')) }}</th>
                        <th>{{ $rp($rows->sum('balance')) }}</th>
                    </tr>
                @empty
                    <tr>
                        <td class="report-indent" colspan="3">
                            Belum ada saldo liabilitas.
                        </td>
                    </tr>
                @endforelse

                <tr class="report-total-row">
                    <th>TOTAL LIABILITAS</th>
                    <th>{{ $rp($openingTotals['total_liabilities']) }}</th>
                    <th>{{ $rp($totalLiabilities) }}</th>
                </tr>

                <tr class="report-section-row">
                    <th colspan="3">EKUITAS</th>
                </tr>

                @foreach($equityRows as $row)
                    <tr>
                        <td class="report-indent">
                            {{ $row->code }} — {{ $row->name }}
                        </td>
                        <td>{{ $rp($row->opening_amount) }}</td>
                        <td>{{ $rp($row->amount) }}</td>
                    </tr>
                @endforeach

                <tr>
                    <td class="report-indent">
                        Laba (Rugi) Tahun Berjalan
                    </td>
                    <td>{{ $rp($openingTotals['current_profit']) }}</td>
                    <td>{{ $rp($currentYearProfit) }}</td>
                </tr>

                <tr class="report-total-row">
                    <th>TOTAL EKUITAS</th>
                    <th>{{ $rp($openingTotals['total_equity']) }}</th>
                    <th>{{ $rp($totalEquity) }}</th>
                </tr>

                <tr class="report-total-row report-grand-row">
                    <th>TOTAL LIABILITAS DAN EKUITAS</th>
                    <th>{{ $rp($openingTotals['total_liabilities_and_equity']) }}</th>
                    <th>{{ $rp($totalLiabilitiesAndEquity) }}</th>
                </tr>
            </tbody>
        </table>
    </div>

    @if($isBalanced)
        <div class="notice">
            <strong>Neraca akhir periode seimbang.</strong>
            Total aset sama dengan total liabilitas dan ekuitas.
        </div>
    @else
        <div class="notice error-notice">
            <strong>Neraca akhir periode belum seimbang.</strong>
            Selisih Rp {{ number_format(abs($difference), 2, ',', '.') }}.
            Periksa jurnal, saldo awal, klasifikasi COA, dan saldo laba awal.
            Sistem tidak membuat jurnal penyeimbang otomatis.
        </div>
    @endif

    @if(! $openingIsBalanced)
        <div class="notice error-notice">
            <strong>Posisi saldo awal periode belum seimbang.</strong>
            Selisih Rp {{ number_format(abs($openingDifference), 2, ',', '.') }}.
        </div>
    @endif

    @if(! $inventoryReconciled)
        <div class="notice error-notice">
            <strong>Persediaan FIFO belum cocok dengan akun Persediaan.</strong>
            Nilai layer FIFO Rp {{ number_format($fifoInventoryValue, 2, ',', '.') }},
            saldo akun Persediaan Rp {{ number_format($inventoryControlBalance, 2, ',', '.') }},
            selisih Rp {{ number_format(abs($inventoryDifference), 2, ',', '.') }}.
            Periksa jurnal saldo awal persediaan dan transaksi terkait.
        </div>
    @endif

    <p class="muted-note">
        Saldo awal menunjukkan posisi sebelum tanggal mulai periode.
        Saldo akhir menunjukkan posisi kumulatif sampai tanggal akhir periode.
        Laba tahun berjalan dihitung dari awal tahun buku sampai masing-masing tanggal posisi.
        Klasifikasi lancar/tidak lancar mengikuti kelompok akun pada Master COA.
    </p>
</section>

@endsection
