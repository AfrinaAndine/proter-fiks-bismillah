
@extends('layouts.app', ['title' => 'Master Data Pajak'])

@section('content')

<style>
    /* ========================================
       HALAMAN MASTER DATA PAJAK
    ======================================== */

    #tax-index-page .tax-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: auto;
    }

    #tax-index-page .tax-table th,
    #tax-index-page .tax-table td {
        padding: 12px 14px;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Semua judul kolom rata tengah */
    #tax-index-page .tax-table th {
        text-align: center !important;
    }

    /* Data kolom */
    #tax-index-page .tax-table td {
        text-align: left;
    }

    /* Kolom Tarif dan Status */
    #tax-index-page .tax-table td:nth-child(3),
    #tax-index-page .tax-table td:nth-child(5) {
        text-align: center !important;
    }

    /* Kolom Aksi */
    #tax-index-page .tax-table th:last-child,
    #tax-index-page .tax-table td:last-child {
        text-align: center !important;
    }

    /* ========================================
       TOMBOL AKSI
    ======================================== */

    #tax-index-page .tax-actions {
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        flex-wrap: nowrap;
        gap: 8px;
        width: 100%;
        margin: 0 auto;
    }

    #tax-index-page .tax-actions form {
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0;
        padding: 0;
    }

    #tax-index-page .tax-actions .button,
    #tax-index-page .tax-actions button {
        box-sizing: border-box;
        width: 105px;
        min-width: 105px;
        max-width: 105px;
        height: 36px;
        min-height: 36px;
        padding: 0 8px;
        margin: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        line-height: 1;
        white-space: nowrap;
    }

    /* ========================================
       RESPONSIVE
    ======================================== */

    @media (max-width: 900px) {
        #tax-index-page .tax-table {
            min-width: 850px;
        }
    }
</style>

<div id="tax-index-page">

    {{-- HEADER --}}
    <div class="toolbar">
        <div>
            <h1>Master Data Pajak</h1>
            <p>
                Kelola tarif PPN yang tersedia untuk Master Barang.
                Perubahan tarif tidak mengubah snapshot transaksi yang sudah dibuat.
            </p>
        </div>

        @can('taxes.manage')
            <a class="button" href="{{ route('taxes.create') }}">
                Tambah Pajak
            </a>
        @endcan
    </div>

    {{-- TABEL MASTER PAJAK --}}
    <section class="panel">

        <div class="table-responsive">

            <table class="tax-table">

                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Pajak</th>
                        <th>Tarif</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($taxes as $tax)

                        <tr>

                            {{-- KODE PAJAK --}}
                            <td>
                                <strong>{{ $tax->code }}</strong>
                            </td>

                            {{-- NAMA PAJAK --}}
                            <td>
                                {{ $tax->name }}
                            </td>

                            {{-- TARIF PAJAK --}}
                            <td>
                                <span class="badge {{ (float) $tax->rate > 0 ? '' : 'badge-muted' }}">
                                    {{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%
                                </span>
                            </td>

                            {{-- KETERANGAN --}}
                            <td>
                                {{ $tax->description ?: '—' }}
                            </td>

                            {{-- STATUS --}}
                            <td>
                                <span class="badge {{ $tax->is_active ? '' : 'badge-muted' }}">
                                    {{ $tax->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td>
                                <div class="tax-actions">

                                    {{-- TOMBOL UBAH --}}
                                    <a
                                        class="button button-outline"
                                        href="{{ route('taxes.edit', $tax) }}"
                                    >
                                        Ubah
                                    </a>

                                    {{-- TOMBOL AKTIF / NONAKTIF --}}
                                    <form
                                        method="POST"
                                        action="{{ route('taxes.toggle-active', $tax) }}"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="button button-outline"
                                        >
                                            {{ $tax->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    {{-- TOMBOL HAPUS --}}
                                    @if(
                                        $tax->products_count +
                                        $tax->purchase_details_count +
                                        $tax->purchase_return_details_count === 0
                                    )

                                        <form
                                            method="POST"
                                            action="{{ route('taxes.destroy', $tax) }}"
                                            onsubmit="return confirm('Hapus data pajak ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="danger"
                                            >
                                                Hapus
                                            </button>
                                        </form>

                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" style="text-align: center;">
                                Belum ada data pajak.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        {{ $taxes->links() }}

    </section>

</div>

@endsection
