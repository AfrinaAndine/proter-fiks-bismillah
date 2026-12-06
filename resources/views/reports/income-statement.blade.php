@extends('layouts.app', ['title' => 'Laporan Laba Rugi'])

@php
    $rp = fn ($value) => number_format((float) $value, 2, ',', '.');
    $minus = fn ($value) => abs((float) $value) < 0.005 ? '0,00' : '(' . number_format((float) $value, 2, ',', '.') . ')';
@endphp

@section('content')
<div class="toolbar financial-report-toolbar">
    <div><h1>Laporan Laba Rugi</h1><p>Pendapatan, HPP FIFO, beban, dan laba/rugi berdasarkan jurnal umum pada periode yang dipilih.</p></div>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
<form class="panel filter-form financial-report-filter" method="get">
    <label>Dari tanggal<input type="date" name="from" value="{{ $from }}" required></label>
    <label>Sampai tanggal<input type="date" name="to" value="{{ $to }}" required></label>
    <button type="submit">Tampilkan</button>
    <a href="{{ route('reports.income-statement') }}">Reset</a>
</form>

<section class="panel financial-report-sheet">
    <div class="report-heading" style="text-align:center">
        <h2>PT Inti Sukses Sumatera</h2>
        <h3>Laporan Laba Rugi</h3>
        <p>Periode {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d F Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d F Y') }}</p>
        <p>(Dalam Rupiah)</p>
    </div>
    <div class="table-responsive">
        <table class="income-statement-table">
            <thead><tr><th>Uraian</th><th>Rincian (Rp)</th><th>Jumlah (Rp)</th></tr></thead>
            <tbody>
                <tr class="report-section-row"><th colspan="3">PENDAPATAN USAHA</th></tr>
                @forelse($operatingRevenues as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->balance) }}</td><td></td></tr>
                @empty
                    <tr><td class="report-indent" colspan="3">Tidak ada pendapatan usaha pada periode ini.</td></tr>
                @endforelse
                @foreach($contraRevenues as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $minus($row->balance) }}</td><td></td></tr>
                @endforeach
                <tr class="report-total-row"><th>Penjualan Bersih</th><th></th><th>{{ $rp($netSales) }}</th></tr>

                <tr class="report-section-row"><th colspan="3">HARGA POKOK PENJUALAN (FIFO PERPETUAL)</th></tr>
                @forelse($costOfGoodsSold as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $minus($row->balance) }}</td><td></td></tr>
                @empty
                    <tr><td class="report-indent" colspan="3">Belum ada HPP yang dijurnal pada periode ini.</td></tr>
                @endforelse
                <tr class="report-total-row"><th>Total Harga Pokok Penjualan</th><th></th><th>{{ $minus($totalCogs) }}</th></tr>
                <tr class="report-total-row report-grand-row"><th>LABA BRUTO</th><th></th><th>{{ $rp($grossProfit) }}</th></tr>

                <tr class="report-section-row"><th colspan="3">BEBAN OPERASIONAL</th></tr>
                @forelse($operatingExpenses as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->balance) }}</td><td></td></tr>
                @empty
                    <tr><td class="report-indent" colspan="3">Tidak ada beban operasional pada periode ini.</td></tr>
                @endforelse
                <tr class="report-total-row"><th>Total Beban Operasional</th><th></th><th>{{ $minus($totalOperatingExpenses) }}</th></tr>
                <tr class="report-total-row report-grand-row"><th>LABA (RUGI) OPERASI</th><th></th><th>{{ $rp($operatingProfit) }}</th></tr>

                <tr class="report-section-row"><th colspan="3">PENDAPATAN DAN BEBAN DI LUAR USAHA</th></tr>
                @foreach($otherRevenues as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $rp($row->balance) }}</td><td></td></tr>
                @endforeach
                @foreach($otherExpenses as $row)
                    <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td>{{ $minus($row->balance) }}</td><td></td></tr>
                @endforeach
                @if($otherRevenues->isEmpty() && $otherExpenses->isEmpty())
                    <tr><td class="report-indent" colspan="3">Tidak ada pendapatan atau beban di luar usaha.</td></tr>
                @endif
                <tr class="report-total-row"><th>Total Pendapatan (Beban) di Luar Usaha</th><th></th><th>{{ $rp($totalOtherRevenue - $totalOtherExpenses) }}</th></tr>
                <tr class="report-total-row report-grand-row"><th>LABA (RUGI) SEBELUM PAJAK PENGHASILAN</th><th></th><th>{{ $rp($profitBeforeTax) }}</th></tr>

                @if($incomeTaxAccountAvailable)
                    @foreach($incomeTaxExpenses as $row)
                        <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td></td><td>{{ $minus($row->balance) }}</td></tr>
                    @endforeach
                    <tr class="report-total-row report-grand-row"><th>LABA (RUGI) BERSIH SETELAH PAJAK</th><th></th><th>{{ $rp($netProfit) }}</th></tr>
                @endif
            </tbody>
        </table>
    </div>
    @if(! $incomeTaxAccountAvailable)
        <div class="notice error-notice"><strong>Laba setelah pajak belum dapat disajikan.</strong>
            @if(! $incomeTaxAccountExists)
                Master COA belum memiliki akun Beban Pajak Penghasilan.
            @else
                Akun Beban Pajak Penghasilan sudah tersedia, tetapi belum ada jurnal pajak yang tercatat pada periode ini.
            @endif
            Angka yang ditampilkan adalah laba/rugi sebelum pajak. Sistem tidak mengestimasi pajak tanpa dasar transaksi.
        </div>
    @endif
    <p class="muted-note">Angka dalam kurung adalah pengurang. HPP berasal dari biaya layer FIFO yang dikonsumsi dan dijurnal saat penjualan diverifikasi, sehingga tidak dihitung ulang dengan rumus periodik. Laporan dihitung langsung dari jurnal umum dan tidak disimpan ke tabel.</p>
</section>
@endsection
