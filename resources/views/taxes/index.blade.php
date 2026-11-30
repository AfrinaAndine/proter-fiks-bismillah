@extends('layouts.app', ['title' => 'Master Data Pajak'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Master Data Pajak</h1>
        <p>Kelola tarif PPN yang tersedia untuk Master Barang. Perubahan tarif tidak mengubah snapshot transaksi yang sudah dibuat.</p>
    </div>
    @can('taxes.manage')
        <a class="button" href="{{ route('taxes.create') }}">Tambah Pajak</a>
    @endcan
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead><tr><th>Kode</th><th>Nama Pajak</th><th>Tarif</th><th>Keterangan</th><th>Status</th><th>Digunakan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($taxes as $tax)
                    <tr>
                        <td><strong>{{ $tax->code }}</strong></td>
                        <td>{{ $tax->name }}</td>
                        <td><span class="badge {{ (float) $tax->rate > 0 ? '' : 'badge-muted' }}">{{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%</span></td>
                        <td>{{ $tax->description ?: '—' }}</td>
                        <td><span class="badge {{ $tax->is_active ? '' : 'badge-muted' }}">{{ $tax->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $tax->products_count }} barang · {{ $tax->purchase_details_count }} pembelian · {{ $tax->purchase_return_details_count }} retur</td>
                        <td>
                            <div class="verification-actions">
                                <a class="button button-outline" href="{{ route('taxes.edit', $tax) }}">Ubah</a>
                                <form method="post" action="{{ route('taxes.toggle-active', $tax) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button button-outline">{{ $tax->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                @if($tax->products_count + $tax->purchase_details_count + $tax->purchase_return_details_count === 0)
                                    <form method="post" action="{{ route('taxes.destroy', $tax) }}" onsubmit="return confirm('Hapus data pajak ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada data pajak.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $taxes->links() }}
</section>
@endsection
