
@extends('layouts.app', ['title' => auth()->user()->can('purchases.verify') && ! auth()->user()->can('purchases.manage') ? 'Verifikasi Pembelian' : 'Pembelian'])

@section('content')

@php
    $verificationOnly = auth()->user()->can('purchases.verify') && ! auth()->user()->can('purchases.manage');
@endphp

<style>
    #purchases-page .purchase-table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Seluruh judul kolom rata tengah */
    #purchases-page .purchase-table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    /* Tanggal dan status rata tengah */
    #purchases-page .purchase-table td:nth-child(2),
    #purchases-page .purchase-table td:nth-child(5) {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    #purchases-page .purchase-table th,
    #purchases-page .purchase-table td {
        padding: 12px 10px;
    }
</style>

<div id="purchases-page">

    <div class="toolbar">
        <div>
            <h1>{{ $verificationOnly ? 'Verifikasi Pembelian' : 'Pembelian' }}</h1>

            <p>
                {{ $verificationOnly
                    ? 'Periksa dokumen struk/faktur yang dilampirkan Admin Pembelian sebelum menyetujui atau menolak transaksi.'
                    : 'Input dan pantau transaksi pembelian. Pembelian yang diajukan menunggu pemeriksaan Kepala Admin.' }}
            </p>
        </div>

        @can('purchases.manage')
            <a class="button" href="{{ route('purchases.create') }}">
                Input Pembelian
            </a>
        @endcan
    </div>

    <section class="panel">

        <div class="table-responsive">

            <table class="purchase-table">

                <thead>
                    <tr>
                        <th>Faktur</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Dokumen Struk/Faktur</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($purchases as $purchase)

                        <tr>
                            <td>
                                {{ $purchase->invoice_number }}
                            </td>

                            <td>
                                {{ $purchase->transaction_date->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $purchase->supplier?->name ?? '—' }}
                            </td>

                            <td>
                                Rp {{ number_format($purchase->total, 0, ',', '.') }}
                            </td>

                            <td>
                                <span class="badge">
                                    {{ $purchase->status }}
                                </span>
                            </td>

                            <td>
                                @if($purchase->receipt_path)
                                    <a href="{{ route('purchases.receipt', $purchase) }}" target="_blank" rel="noopener">
                                        Lihat Dokumen
                                    </a>

                                    <small class="field-hint">
                                        {{ $purchase->receipt_original_name ?: 'Dokumen pembelian terlampir' }}
                                    </small>
                                @else
                                    <span class="muted">
                                        Dokumen belum diunggah
                                    </span>
                                @endif
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" style="text-align: center;">
                                Belum ada pembelian.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $purchases->links() }}

    </section>

</div>

@endsection
