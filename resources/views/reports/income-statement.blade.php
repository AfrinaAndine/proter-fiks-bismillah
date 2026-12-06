
@extends('layouts.app', ['title' => 'Laporan Laba Rugi'])

@php
    $rp = fn ($value) => number_format((float) $value, 2, ',', '.');
    $minus = fn ($value) => abs((float) $value) < 0.005 ? '0,00' : '(' . number_format((float) $value, 2, ',', '.') . ')';
@endphp

@section('content')
<<<<<<< HEAD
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
=======

{{-- Header Laporan --}}
<div class="toolbar">
    <div>
        <h1>Laporan Laba Rugi</h1>
        <p>Penyajian pendapatan, HPP FIFO, beban, dan laba/rugi berdasarkan jurnal umum yang telah terbentuk.</p>
    </div>
</div>

{{-- Filter Periode --}}
<form class="panel filter-form journal-filter" method="GET" action="{{ route('reports.income-statement') }}">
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
            href="{{ route('reports.income-statement') }}"
        >
            Reset
        </a>
    </div>
</form>

{{-- Isi Laporan Laba Rugi --}}
<section class="panel">

    {{-- Identitas Laporan --}}
    <div class="report-heading" style="text-align:center">
        <h2>PT Inti Sukses Sumatera</h2>
        <h3>Laporan Laba Rugi</h3>
        <p>
            Periode
            {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d F Y') }}
            s.d.
            {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d F Y') }}
        </p>
>>>>>>> eac70b18a09f56a3fe8d2df38592a8de8cc85083
    </div>

    <div class="table-responsive">
        <table class="income-statement-table">
<<<<<<< HEAD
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
=======
            <thead>
                <tr>
                    <th>Uraian</th>
                    <th>Nominal (Rp)</th>
                </tr>
            </thead>

            <tbody>

                {{-- Pendapatan Usaha --}}
                <tr class="report-section-row">
                    <th colspan="2">PENDAPATAN USAHA</th>
                </tr>

                @forelse($operatingRevenues as $row)
                    <tr>
                        <td>{{ $row->code }} — {{ $row->name }}</td>
                        <td>{{ number_format($row->balance, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            Tidak ada pendapatan usaha pada periode ini.
                        </td>
                    </tr>
                @endforelse

                <tr>
                    <td>Retur dan Potongan Penjualan</td>
                    <td>
                        ({{ number_format($totalContraRevenue, 2, ',', '.') }})
                    </td>
                </tr>

                <tr class="report-total-row">
                    <th>Penjualan Bersih</th>
                    <th>{{ number_format($netSales, 2, ',', '.') }}</th>
                </tr>

                {{-- Harga Pokok Penjualan --}}
                <tr class="report-section-row">
                    <th colspan="2">
                        HARGA POKOK PENJUALAN — METODE FIFO PERPETUAL
                    </th>
                </tr>

                @forelse($costOfGoodsSold as $row)
                    <tr>
                        <td>
                            {{ $row->code }} — {{ $row->name }}
                            (HPP dari layer FIFO yang terjual)
                        </td>
                        <td>
                            ({{ number_format($row->balance, 2, ',', '.') }})
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            Belum ada HPP yang dijurnal pada periode ini.
                        </td>
                    </tr>
                @endforelse

                <tr class="report-total-row">
                    <th>Laba Bruto</th>
                    <th>{{ number_format($grossProfit, 2, ',', '.') }}</th>
                </tr>

                {{-- Beban Operasi --}}
                <tr class="report-section-row">
                    <th colspan="2">BEBAN OPERASI PERUSAHAAN</th>
                </tr>

                @forelse($operatingExpenses as $row)
                    <tr>
                        <td>{{ $row->code }} — {{ $row->name }}</td>
                        <td>
                            ({{ number_format($row->balance, 2, ',', '.') }})
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            Tidak ada beban operasional pada periode ini.
                        </td>
                    </tr>
                @endforelse

                <tr class="report-total-row">
                    <th>Laba Operasi</th>
                    <th>{{ number_format($operatingProfit, 2, ',', '.') }}</th>
                </tr>

                {{-- Pendapatan dan Beban Nonoperasional --}}
                <tr class="report-section-row">
                    <th colspan="2">
                        PENDAPATAN DAN BEBAN NONOPERASIONAL
                    </th>
                </tr>

                @forelse($otherRevenues as $row)
                    <tr>
                        <td>{{ $row->code }} — {{ $row->name }}</td>
                        <td>
                            {{ number_format($row->balance, 2, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            Tidak ada pendapatan nonoperasional.
                        </td>
                    </tr>
                @endforelse
>>>>>>> eac70b18a09f56a3fe8d2df38592a8de8cc85083

                @forelse($otherExpenses as $row)
                    <tr>
                        <td>{{ $row->code }} — {{ $row->name }}</td>
                        <td>
                            ({{ number_format($row->balance, 2, ',', '.') }})
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            Tidak ada beban nonoperasional.
                        </td>
                    </tr>
                @endforelse

                <tr class="report-total-row">
                    <th>Laba (Rugi) Sebelum Pajak Penghasilan</th>
                    <th>
                        {{ number_format($profitBeforeTax, 2, ',', '.') }}
                    </th>
                </tr>

                {{-- Pajak Penghasilan --}}
                @if($incomeTaxAccountAvailable)
<<<<<<< HEAD
                    @foreach($incomeTaxExpenses as $row)
                        <tr><td class="report-indent">{{ $row->code }} — {{ $row->name }}</td><td></td><td>{{ $minus($row->balance) }}</td></tr>
                    @endforeach
                    <tr class="report-total-row report-grand-row"><th>LABA (RUGI) BERSIH SETELAH PAJAK</th><th></th><th>{{ $rp($netProfit) }}</th></tr>
=======

                    @forelse($incomeTaxExpenses as $row)
                        <tr>
                            <td>{{ $row->code }} — {{ $row->name }}</td>
                            <td>
                                ({{ number_format($row->balance, 2, ',', '.') }})
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">
                                Akun pajak tersedia tetapi belum ada beban pajak yang dijurnal.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="report-total-row">
                        <th>Laba (Rugi) Setelah Pajak</th>
                        <th>{{ number_format($netProfit, 2, ',', '.') }}</th>
                    </tr>

>>>>>>> eac70b18a09f56a3fe8d2df38592a8de8cc85083
                @endif

            </tbody>
        </table>
    </div>

    {{-- Pemberitahuan Pajak --}}
    @if(! $incomeTaxAccountAvailable)
        <div class="notice error-notice">
            <strong>Laba setelah pajak belum dapat disajikan.</strong>

            @if(! $incomeTaxAccountExists)
                Master COA belum memiliki akun Beban Pajak Penghasilan.
            @else
                Akun Beban Pajak Penghasilan sudah tersedia, tetapi belum ada jurnal pajak yang tercatat pada periode ini.
            @endif
<<<<<<< HEAD
            Angka yang ditampilkan adalah laba/rugi sebelum pajak. Sistem tidak mengestimasi pajak tanpa dasar transaksi.
        </div>
    @endif
    <p class="muted-note">Angka dalam kurung adalah pengurang. HPP berasal dari biaya layer FIFO yang dikonsumsi dan dijurnal saat penjualan diverifikasi, sehingga tidak dihitung ulang dengan rumus periodik. Laporan dihitung langsung dari jurnal umum dan tidak disimpan ke tabel.</p>
=======

            Angka yang ditampilkan adalah laba/rugi sebelum pajak.
            Sistem tidak mengestimasi pajak tanpa dasar transaksi dan
            kebijakan pajak yang ditetapkan.
        </div>
    @endif

    {{-- Catatan Metode Persediaan --}}
    <div class="notice">
        <strong>Catatan metode persediaan:</strong>
        VOGILE menggunakan sistem perpetual FIFO. Karena itu HPP ditarik
        dari biaya layer FIFO yang dikonsumsi dan dijurnal saat penjualan
        diverifikasi. Rincian persediaan awal, pembelian, retur pembelian,
        dan persediaan akhir tersedia pada Stock Card/laporan pembelian
        sebagai informasi pendukung dan tidak dihitung ulang dalam HPP
        agar tidak terjadi penghitungan ganda.
    </div>

    {{-- Catatan Tambahan --}}
    <p class="muted-note">
        Laporan ini merupakan laporan laba rugi internal berbasis COA dan
        jurnal yang tersedia. Penghasilan komprehensif lain belum
        ditampilkan karena belum terdapat akun/jurnal OCI pada Master COA.
        Untuk satu set lengkap laporan keuangan bertujuan umum, masih
        diperlukan laporan perubahan ekuitas, arus kas, dan catatan atas
        laporan keuangan.
    </p>

>>>>>>> eac70b18a09f56a3fe8d2df38592a8de8cc85083
</section>

@endsection
