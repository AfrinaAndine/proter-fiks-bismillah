
@extends('layouts.app', ['title' => 'Retur Penjualan'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Retur Penjualan</h1>
        <p>Retur penjualan langsung memperbarui stok FIFO dan jurnal umum setelah disimpan.</p>
    </div>
    @can('sale-returns.manage')
        <a class="button" href="{{ route('sale-returns.create') }}">Input Retur</a>
    @endcan
</div>

<section class="panel sale-return-panel">
    <div class="table-responsive sale-return-table-wrap">
        <table class="sale-return-table">
            <colgroup>
                <col style="width: 165px;">
                <col style="width: 190px;">
                <col style="width: 145px;">
                <col style="width: 125px;">
                <col style="width: 155px;">
                <col style="width: 245px;">
                <col style="width: 160px;">
                <col style="width: 120px;">
                <col style="width: 190px;">
            </colgroup>

            <thead>
                <tr>
                    <th>NO. RETUR</th>
                    <th>PENJUALAN</th>
                    <th>PELANGGAN</th>
                    <th>TANGGAL</th>
                    <th>DPP</th>
                    <th>PPN</th>
                    <th>TOTAL</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>

            <tbody>
                @forelse($returns as $return)
                    <tr>
                        <td class="return-number-cell">
                            {{ $return->return_number }}
                        </td>

                        <td>
                            {{ $return->sale_id }}
                        </td>

                        <td>
                            {{ $return->sale?->customer?->name ?? '—' }}
                        </td>

                        <td>
                            {{ $return->transaction_date->format('d/m/Y') }}
                        </td>

                        <td class="return-money-cell">
                            Rp {{ number_format((float) $return->taxable_amount, 2, ',', '.') }}
                        </td>

                        <td class="return-money-cell">
                            PPN {{ number_format((float) $return->tax_rate, 0, ',', '.') }}%
                            · Rp {{ number_format((float) $return->tax_amount, 2, ',', '.') }}
                        </td>

                        <td class="return-money-cell">
                            Rp {{ number_format((float) $return->total, 2, ',', '.') }}
                        </td>

                        <td>
                            <span class="badge">{{ $return->status }}</span>
                        </td>

                        <td>
                            <a class="button button-outline return-action-button"
                               href="{{ route('sale-returns.show', $return) }}">
                                Lihat / Cetak Form
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="return-empty-cell">
                            Belum ada retur penjualan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $returns->links() }}
</section>
@endsection
