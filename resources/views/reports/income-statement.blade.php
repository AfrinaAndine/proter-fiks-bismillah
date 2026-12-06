
@extends('layouts.app', ['title' => 'Laporan Laba Rugi'])

@section('content')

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
    </div>

    <div class="table-responsive">
        <table class="income-statement-table">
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

</section>

@endsection
