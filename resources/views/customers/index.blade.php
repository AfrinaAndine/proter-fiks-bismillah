
@extends('layouts.app', ['title' => 'Master Pelanggan'])

@section('content')

<div class="toolbar">
    <div>
        <h1>Master Pelanggan</h1>
        <p>Data pelanggan yang digunakan pada transaksi penjualan.</p>
    </div>

    <a class="button" href="{{ route('customers.create') }}">
        Tambah Pelanggan
    </a>
</div>

<section class="panel">
    <div class="table-responsive">
        <table class="customer-table">
            <colgroup>
                <col style="width: 32%">
                <col style="width: 20%">
                <col style="width: 38%">
                <col style="width: 10%">
            </colgroup>

            <thead>
                <tr>
                    <th>Kode Pelanggan</th>
                    <th>Nama</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td>{{ $customer->id }}</td>
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->address ?: '—' }}</td>
                        <td class="customer-action-cell">
                            <a
                                href="{{ route('customers.edit', $customer) }}"
                                class="customer-edit-button">
                                Ubah
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="customer-empty-cell">
                            Belum ada data pelanggan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}
</section>

<style>
    .customer-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }

    .customer-table th {
        text-align: center !important;
        vertical-align: middle;
    }

    .customer-table td {
        vertical-align: middle;
        overflow-wrap: break-word;
    }

    .customer-action-cell,
    .customer-empty-cell {
        text-align: center !important;
    }

    .customer-action-cell {
        white-space: nowrap;
    }

    .customer-edit-button,
    .customer-edit-button:visited {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        min-width: 75px;
        padding: 9px 12px !important;
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #168b8b !important;
        border: 1px solid #168b8b !important;
        border-radius: 8px !important;
        box-shadow: none !important;
        text-decoration: none !important;
        font-weight: 600;
    }

    .customer-edit-button:hover {
        background: #eaf6f5 !important;
        color: #126f70 !important;
    }

    @media (max-width: 768px) {
        .customer-table {
            min-width: 650px;
        }
    }
</style>

@endsection
