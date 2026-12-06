
@extends('layouts.app', ['title' => 'Master Supplier'])

@section('content')

<style>
    /* =====================================
       MASTER SUPPLIER - TABEL
    ===================================== */

    #supplier-index-page .supplier-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    #supplier-index-page .supplier-table th,
    #supplier-index-page .supplier-table td {
        padding: 13px 12px;
        vertical-align: middle;
    }

    /* Semua judul kolom rata tengah */
    #supplier-index-page .supplier-table th {
        text-align: center !important;
    }

    /* Lebar kolom */
    #supplier-index-page .supplier-table th:nth-child(1),
    #supplier-index-page .supplier-table td:nth-child(1) {
        width: 23%;
    }

    #supplier-index-page .supplier-table th:nth-child(2),
    #supplier-index-page .supplier-table td:nth-child(2) {
        width: 24%;
    }

    #supplier-index-page .supplier-table th:nth-child(3),
    #supplier-index-page .supplier-table td:nth-child(3) {
        width: 23%;
    }

    #supplier-index-page .supplier-table th:nth-child(4),
    #supplier-index-page .supplier-table td:nth-child(4) {
        width: 20%;
    }

    #supplier-index-page .supplier-table th:nth-child(5),
    #supplier-index-page .supplier-table td:nth-child(5) {
        width: 10%;
        text-align: center !important;
    }

    /* Kolom aksi */
    #supplier-index-page .supplier-action {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    #supplier-index-page .supplier-action a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
    }

    /* Responsif */
    @media (max-width: 768px) {
        #supplier-index-page .table-responsive {
            overflow-x: auto;
        }

        #supplier-index-page .supplier-table {
            min-width: 750px;
        }
    }
</style>

<div id="supplier-index-page">

    {{-- HEADER --}}
    <div class="toolbar">
        <div>
            <h1>Master Supplier</h1>
            <p>Data pemasok untuk transaksi pembelian langsung.</p>
        </div>

        <a class="button" href="{{ route('suppliers.create') }}">
            Tambah Supplier
        </a>
    </div>

    {{-- TABEL SUPPLIER --}}
    <section class="panel">

        <div class="table-responsive">
            <table class="supplier-table">

                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Supplier</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($suppliers as $supplier)

                        <tr>
                            <td>{{ $supplier->supplier_code }}</td>

                            <td>{{ $supplier->name }}</td>

                            <td>{{ $supplier->company_email ?: '—' }}</td>

                            <td>{{ $supplier->phone_number ?: '—' }}</td>

                            <td class="supplier-action">
                                <a href="{{ route('suppliers.edit', $supplier) }}">
                                    Ubah
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" style="text-align: center;">
                                Belum ada data supplier.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- PAGINATION --}}
        {{ $suppliers->links() }}

    </section>

</div>

@endsection