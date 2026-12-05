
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
        <table class="tax-master-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Pajak</th>
                    <th>Tarif</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th class="tax-action-heading">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($taxes as $tax)
                    <tr>
                        <td><strong>{{ $tax->code }}</strong></td>

                        <td>{{ $tax->name }}</td>

                        <td>
                            <span class="badge {{ (float) $tax->rate > 0 ? '' : 'badge-muted' }}">
                                {{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%
                            </span>
                        </td>

                        <td>{{ $tax->description ?: '—' }}</td>

                        <td>
                            <span class="badge {{ $tax->is_active ? '' : 'badge-muted' }}">
                                {{ $tax->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>


                        <td class="tax-action-cell">
                            <div class="tax-action-group">

                                {{-- Tombol utama --}}
                                <a class="button button-outline tax-edit-button"
                                   href="{{ route('taxes.edit', $tax) }}">
                                    Ubah
                                </a>

                                {{-- Menu tindakan lainnya --}}
                                <details class="tax-action-dropdown">
                                    <summary class="tax-more-button">
                                        Lainnya
                                        <span class="tax-chevron">⌄</span>
                                    </summary>

                                    <div class="tax-dropdown-menu">

                                        {{-- Aktifkan / Nonaktifkan --}}
                                        <form method="post"
                                              action="{{ route('taxes.toggle-active', $tax) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="tax-dropdown-item">
                                                {{ $tax->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        {{-- Hapus hanya jika belum digunakan --}}
                                        @if($tax->products_count + $tax->purchase_details_count + $tax->purchase_return_details_count === 0)
                                            <form method="post"
                                                  action="{{ route('taxes.destroy', $tax) }}"
                                                  onsubmit="return confirm('Hapus data pajak ini?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="tax-dropdown-item tax-delete-item">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </details>

                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="7">Belum ada data pajak.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $taxes->links() }}
</section>
@endsection
