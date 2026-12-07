
@extends('layouts.app', ['title' => 'Master Barang'])

@section('content')

<style>
    /* ========================================
       FORM FILTER MASTER BARANG
    ======================================== */
    .products-filter {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        align-items: end;
    }

    .products-filter .filter-actions {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* ========================================
       TABEL MASTER BARANG
    ======================================== */
    .products-table {
        width: 100%;
        border-collapse: collapse;
    }

    .products-table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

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

    /* Tampilan layar kecil */
    @media (max-width: 768px) {
        .products-filter {
            grid-template-columns: 1fr;
        }

        .products-filter .filter-actions {
            grid-column: 1;
        }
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

{{-- FILTER KATEGORI DAN KODE BARANG --}}
<form
    class="panel products-filter"
    method="GET"
    action="{{ route('products.index') }}"
>
    <label>
        Kategori Barang
        <select name="category">
            <option value="">Semua Kategori</option>

            @foreach($categories as $category)
                <option
                    value="{{ $category }}"
                    @selected(($selectedCategory ?? '') === $category)
                >
                    {{ $category }}
                </option>
            @endforeach
        </select>
    </label>

    <label>
        Kode Barang
        <select name="code">
            <option value="">Semua Kode Barang</option>

            @foreach($productCodes as $code)
                <option
                    value="{{ $code }}"
                    @selected(($selectedCode ?? '') === $code)
                >
                    {{ $code }}
                </option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit">Tampilkan</button>

        <a
            class="button button-outline"
            href="{{ route('products.index') }}"
        >
            Reset
        </a>
    </div>
</form>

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
                        <td>{{ $product->code }}</td>

                        {{-- Nama Barang --}}
                        <td>{{ $product->name }}</td>

                        {{-- Kategori --}}
                        <td>
                            <span class="badge">
                                {{ $product->category }}
                            </span>
                        </td>

                        {{-- Satuan --}}
                        <td>{{ $product->unit ?? '—' }}</td>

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
                            Tidak ada barang yang sesuai dengan filter.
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
