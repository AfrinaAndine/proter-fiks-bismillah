@extends('layouts.app', ['title' => 'Master Jenis Pajak'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Master Jenis Pajak</h1>
        <p>Daftar jenis transaksi pajak beserta akun jurnalnya, diinput oleh Kepala Admin. Dipakai pada menu Transaksi Pajak.</p>
    </div>
    <a class="button" href="{{ route('tax-types.create') }}">Tambah Jenis Pajak</a>
</div>
<section class="panel">
    <div class="table-responsive">
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Kelompok Pajak</th><th>Jurnal</th><th>Keterangan</th><th>Status</th><th>Dipakai</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($taxTypes as $type)
                <tr>
                    <td><strong>{{ $type->code }}</strong></td>
                    <td>{{ $type->name }}</td>
                    <td><span class="badge">{{ $type->tax_group }}</span></td>
                    <td>{{ $type->journalSummary() }}</td>
                    <td>{{ $type->description ?: '—' }}</td>
                    <td><span class="badge {{ $type->is_active ? '' : 'badge-muted' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td>{{ $type->transactions_count }} transaksi</td>
                    <td>
                        <div class="verification-actions">
                            <a class="button button-outline" href="{{ route('tax-types.edit', $type) }}">Ubah</a>
                            <form method="post" action="{{ route('tax-types.toggle-active', $type) }}">@csrf @method('PATCH')
                                <button type="submit" class="button button-outline">{{ $type->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada jenis pajak. Klik Tambah Jenis Pajak untuk mengisi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $taxTypes->links() }}
</section>
@endsection
