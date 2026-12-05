@extends('layouts.app', ['title' => 'Retur Penjualan'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Retur Penjualan</h1>
        <p>Retur penjualan langsung memperbarui stok FIFO dan jurnal umum setelah disimpan.</p>
    </div>
    @can('sale-returns.manage')<a class="button" href="{{ route('sale-returns.create') }}">Input Retur</a>@endcan
</div>
<section class="panel"><div class="table-responsive"><table>
<thead><tr><th>No. Retur</th><th>Penjualan</th><th>Pelanggan</th><th>Tanggal</th><th>DPP</th><th>PPN</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($returns as $return)
<tr>
    <td>{{ $return->return_number }}</td><td>{{ $return->sale_id }}</td><td>{{ $return->sale?->customer?->name }}</td>
    <td>{{ $return->transaction_date->format('d/m/Y') }}</td>
    <td>Rp {{ number_format((float) $return->taxable_amount,2,',','.') }}</td>
    <td>PPN {{ number_format((float) $return->tax_rate,0,',','.') }}% · Rp {{ number_format((float) $return->tax_amount,2,',','.') }}</td>
    <td>Rp {{ number_format((float) $return->total,2,',','.') }}</td>
    <td><span class="badge">{{ $return->status }}</span></td>
    <td><a class="button button-outline" href="{{ route('sale-returns.show', $return) }}">Lihat / Cetak Form</a></td>
</tr>
@empty<tr><td colspan="9">Belum ada retur penjualan.</td></tr>@endforelse
</tbody></table></div>{{ $returns->links() }}</section>
@endsection
