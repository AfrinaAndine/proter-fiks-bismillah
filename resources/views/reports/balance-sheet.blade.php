@extends('layouts.app', ['title' => 'Laporan Posisi Keuangan'])

@php
    $rp = function ($value) {
        $value = (float) $value;
        if (abs($value) < 0.005) {
            return '0,00';
        }

        return $value < 0 ? '(' . number_format(abs($value), 2, ',', '.') . ')' : number_format($value, 2, ',', '.');
    };
    // Akun kontra aset (akumulasi penyusutan) ditampilkan di kelompoknya
    // sendiri sebagai pengurang, dengan nilai negatif.
    $assetRows = $assets->map(fn ($row) => (object) array_merge((array) $row, ['amount' => $row->balance, 'is_contra' => false]))
        ->concat($contraAssets->map(fn ($row) => (object) array_merge((array) $row, ['amount' => -$row->balance, 'is_contra' => true])))
        ->sortBy('code')->values();
    $assetGroupOrder = ['Aset Lancar' => 1, 'Aset Tidak Lancar' => 2];
    $assetGroups = $assetRows->groupBy(fn ($row) => $row->account_group ?: 'Aset Lainnya')
        ->sortBy(fn ($rows, $group) => $assetGroupOrder[$group] ?? 9);
    $liabilityGroupOrder = ['Liabilitas Jangka Pendek' => 1, 'Liabilitas Jangka Panjang' => 2];
    $liabilityGroups = $liabilities->groupBy(fn ($row) => $row->account_group ?: 'Liabilitas Lainnya')
        ->sortBy(fn ($rows, $group) => $liabilityGroupOrder[$group] ?? 9);
    $equityRows = $equity->map(fn ($row) => (object) array_merge((array) $row, ['amount' => $row->balance, 'is_contra' => false]))
        ->concat($contraEquity->map(fn ($row) => (object) array_merge((array) $row, ['amount' => -$row->balance, 'is_contra' => true])))
        ->sortBy('code')->values();
@endphp

@section('content')
<div class="toolbar financial-report-toolbar">
    <div><h1>Laporan Posisi Keuangan (Neraca)</h1><p>Saldo aset, liabilitas, dan ekuitas berdasarkan jurnal umum sampai tanggal laporan.</p></div>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
<form class="panel filter-form financial-report-filter" method="get">
    <label>Per tanggal<input type="date" name="as_of" value="{{ $asOf }}" required></label>
    <button type="submit">Tampilkan</button>
    <a href="{{ route('reports.balance-sheet') }}">Reset</a>
</form>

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

<section class="panel financial-report-sheet">
    <div class="report-heading" style="text-align:center">
        <h2>PT Inti Sukses Sumatera</h2>
        <h3>Laporan Posisi Keuangan (Neraca)</h3>
        <p>Per {{ \Illuminate\Support\Carbon::parse($asOf)->translatedFormat('d F Y') }}</p>
        <p>(Dalam Rupiah)</p>
    </div>
    <div class="table-responsive">
        <table class="balance-sheet-table">
            <thead><tr><th>Uraian</th><th>Rincian (Rp)</th><th>Jumlah (Rp)</th></tr></thead>
            <tbody>
                <tr class="report-section-row"><th colspan="3">ASET</th></tr>
                @forelse($assetGroups as $group => $rows)
                    <tr class="report-group-row"><th colspan="3">{{ $group }}</th></tr>
                    @foreach($rows as $row)
                        <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->amount) }}</td><td></td></tr>
                    @endforeach
                    <tr class="report-total-row"><th>Total {{ $group }}</th><th></th><th>{{ $rp($rows->sum('amount')) }}</th></tr>
                @empty
                    <tr><td class="report-indent" colspan="3">Belum ada saldo aset.</td></tr>
                @endforelse
                <tr class="report-total-row report-grand-row"><th>TOTAL ASET</th><th></th><th>{{ $rp($totalAssets) }}</th></tr>

                <tr class="report-section-row"><th colspan="3">LIABILITAS</th></tr>
                @forelse($liabilityGroups as $group => $rows)
                    <tr class="report-group-row"><th colspan="3">{{ $group }}</th></tr>
                    @foreach($rows as $row)
                        <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->balance) }}</td><td></td></tr>
                    @endforeach
                    <tr class="report-total-row"><th>Total {{ $group }}</th><th></th><th>{{ $rp($rows->sum('balance')) }}</th></tr>
                @empty
                    <tr><td class="report-indent" colspan="3">Belum ada saldo liabilitas.</td></tr>
                @endforelse
                <tr class="report-total-row"><th>TOTAL LIABILITAS</th><th></th><th>{{ $rp($totalLiabilities) }}</th></tr>

                <tr class="report-section-row"><th colspan="3">EKUITAS</th></tr>
                @foreach($equityRows as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->amount) }}</td><td></td></tr>
                @endforeach
                <tr><td class="report-indent">Laba (Rugi) Tahun Berjalan{{ $currentYearProfitIsBeforeTax ? ' (sebelum pajak)' : '' }}</td><td>{{ $rp($currentYearProfit) }}</td><td></td></tr>
                <tr class="report-total-row"><th>TOTAL EKUITAS</th><th></th><th>{{ $rp($totalEquity) }}</th></tr>
                <tr class="report-total-row report-grand-row"><th>TOTAL LIABILITAS DAN EKUITAS</th><th></th><th>{{ $rp($totalLiabilitiesAndEquity) }}</th></tr>
            </tbody>
        </table>
    </div>
    @if($isBalanced)
        <div class="notice"><strong>Neraca seimbang.</strong> Total aset sama dengan total liabilitas dan ekuitas.</div>
    @else
        <div class="notice error-notice"><strong>Neraca belum seimbang.</strong> Selisih Rp {{ number_format(abs($difference), 2, ',', '.') }}. Periksa jurnal, saldo awal, klasifikasi COA, dan saldo laba awal. Sistem tidak membuat jurnal penyeimbang otomatis.</div>
    @endif
    @if(! $inventoryReconciled)
        <div class="notice error-notice"><strong>Persediaan FIFO belum cocok dengan akun Persediaan.</strong>
            Nilai layer FIFO Rp {{ number_format($fifoInventoryValue, 2, ',', '.') }}, saldo akun Persediaan Rp {{ number_format($inventoryControlBalance, 2, ',', '.') }}, selisih Rp {{ number_format(abs($inventoryDifference), 2, ',', '.') }}. Periksa jurnal saldo awal persediaan dan transaksi terkait.
        </div>
    @endif
    <p class="muted-note">Angka dalam kurung adalah pengurang (misalnya akumulasi penyusutan dan prive). Laba tahun berjalan dihitung dari 1 Januari sampai tanggal laporan (tahun buku kalender). Klasifikasi lancar/tidak lancar mengikuti kelompok akun pada Master COA.</p>
</section>
@endsection
