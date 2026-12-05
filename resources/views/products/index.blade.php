
@extends('layouts.app', ['title' => 'Master Barang'])

@section('content')

<style>
    /* ========================================
       TABEL MASTER BARANG
    ======================================== */

    .products-table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Semua judul kolom rata tengah */
    .products-table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    /* Perataan isi tabel */
    .products-table tbody td {
        vertical-align: middle !important;
    }

    /* Kolom kategori */
    .products-table th:nth-child(3),
    .products-table td:nth-child(3) {
        text-align: center !important;
    }

    /* Kolom satuan */
    .products-table th:nth-child(4),
    .products-table td:nth-child(4) {
        text-align: center !important;
    }

    /* Kolom stok */
    .products-table th:nth-child(5),
    .products-table td:nth-child(5) {
        text-align: center !important;
    }

    /* Kolom tarif PPN */
    .products-table th:nth-child(7),
    .products-table td:nth-child(7) {
        text-align: center !important;
    }

    /* Kolom aksi */
    .products-table th:last-child,
    .products-table td:last-child {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }
</style>

{{-- HEADER --}}
<div class="toolbar">
    <div>
        <h1>Master Barang</h1>
        <p>
            Daftar barang, kategori, harga satuan, dan pengaturan pajak.
            Saldo stok berubah melalui transaksi yang disetujui.
        </p>
    </div>

    @can('products.manage')
        <a class="button" href="{{ route('products.create') }}">
            Tambah Barang
        </a>
    @endcan
</div>

{{-- TABEL MASTER BARANG --}}
<section class="panel">

    <div class="table-responsive">

        <table class="products-table">

            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Stok</th>
                    <th>Harga Satuan</th>
                    <th>Tarif PPN</th>

                    @can('products.manage')
                        <th>Aksi</th>
                    @endcan
                </tr>
            </thead>

            <tbody>

                @forelse($products as $product)

                    <tr>

                        {{-- Kode Barang --}}
                        <td>
                            {{ $product->code }}
                        </td>

                        {{-- Nama Barang --}}
                        <td>
                            {{ $product->name }}
                        </td>

                        {{-- Kategori --}}
                        <td>
                            <span class="badge">
                                {{ $product->category }}
                            </span>
                        </td>

                        {{-- Satuan --}}
                        <td>
                            {{ $product->unit ?? '—' }}
                        </td>

                        {{-- Stok Tanpa Desimal --}}
                        <td>
                            {{ number_format((float) $product->stock_quantity, 0, ',', '.') }}
                        </td>

                        {{-- Harga Satuan --}}
                        <td>
                            Rp {{ number_format((float) $product->unit_price, 2, ',', '.') }}
                        </td>

                        {{-- Tarif PPN --}}
                        <td>
                            <span class="badge {{ (float) $product->tax_rate > 0 ? '' : 'badge-muted' }}">
                                {{ $product->tax?->name ?? ((float) $product->tax_rate > 0
                                    ? 'PPN '.rtrim(rtrim(number_format((float) $product->tax_rate, 2, ',', '.'), '0'), ',').'%'
                                    : 'Non-PPN 0%') }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        @can('products.manage')
                            <td>
                                <a href="{{ route('products.edit', $product) }}">
                                    Ubah
                                </a>
                            </td>
                        @endcan

                    </tr>

                @empty

                    <tr>
                        <td colspan="{{ auth()->user()->can('products.manage') ? 8 : 7 }}">
                            Belum ada data barang.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- PAGINATION --}}
    {{ $products->links() }}

</section>

@endsection
