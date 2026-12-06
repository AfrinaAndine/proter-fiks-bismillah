
@extends('layouts.app', ['title' => auth()->user()->can('purchase-returns.verify') && ! auth()->user()->can('purchase-returns.manage') ? 'Verifikasi Retur Pembelian' : 'Retur Pembelian'])

@section('content')
@php($verificationOnly = auth()->user()->can('purchase-returns.verify') && ! auth()->user()->can('purchase-returns.manage'))

<div class="toolbar">
    <div>
        <h1>{{ $verificationOnly ? 'Verifikasi Retur Pembelian' : 'Retur Pembelian' }}</h1>
        <p>{{ $verificationOnly ? 'Periksa faktur retur yang dilampirkan Admin Pembelian sebelum menyetujui atau menolak transaksi.' : 'Admin Pembelian mengajukan retur beserta faktur retur; Kepala Admin memeriksa dokumennya.' }}</p>
    </div>

    @can('purchase-returns.manage')
        <a class="button" href="{{ route('purchase-returns.create') }}">Input Retur Pembelian</a>
    @endcan
</div>

<section class="panel">
    <div class="table-responsive admin-transaction-wrap">
        <table class="admin-transaction-table purchase-return-verification-table">
            <colgroup>
                <col style="width: 220px">
                <col style="width: 220px">
                <col style="width: 115px">
                <col style="width: 155px">
                <col style="width: 145px">
                <col style="width: 160px">
                <col style="width: 110px">
                <col style="width: 235px">
                <col style="width: 180px">
            </colgroup>

            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Faktur Asal</th>
                    <th>Tanggal</th>
                    <th>DPP Kena PPN</th>
                    <th>PPN</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Faktur Retur</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($returns as $return)
                    <tr>
                        <td class="transaction-number-cell">
                            {{ $return->return_number }}
                        </td>

                        <td class="transaction-number-cell">
                            {{ $return->purchase_invoice_number }}
                        </td>

                        <td class="transaction-date-cell">
                            {{ $return->transaction_date->format('d/m/Y') }}
                        </td>

                        <td>
                            Rp {{ number_format((float) $return->taxable_amount, 2, ',', '.') }}
                        </td>

                        <td>
                            Rp {{ number_format((float) $return->tax_amount, 2, ',', '.') }}
                        </td>

                        <td>
                            Rp {{ number_format((float) $return->total, 2, ',', '.') }}
                        </td>

                        <td class="transaction-status-cell">
                            <span class="badge">{{ $return->status }}</span>
                        </td>

                        <td class="transaction-document-cell">
                            @if($return->return_invoice_path)
                                <a href="{{ route('purchase-returns.document', $return) }}" target="_blank" rel="noopener">
                                    Lihat Faktur Retur
                                </a>
                                <small class="field-hint">
                                    {{ $return->return_invoice_original_name ?: 'Dokumen terlampir' }}
                                </small>
                            @else
                                <span class="muted">Belum diunggah</span>
                            @endif
                        </td>

                        <td class="transaction-action-cell">
                            @if($return->status === 'pending' && auth()->user()->can('purchase-returns.verify'))
                                <div class="transaction-action-group">
                                    <form method="post"
                                          action="{{ route('purchase-returns.verify', $return) }}"
                                          class="verification-approve-form">
                                        @csrf
                                        <button type="submit">Setujui</button>
                                    </form>

                                    <button
                                        type="button"
                                        class="danger verification-reject-trigger"
                                        data-open-reject-dialog
                                        data-reject-url="{{ route('purchase-returns.reject', $return) }}"
                                        data-reject-label="retur pembelian ini">
                                        Tolak
                                    </button>
                                </div>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="transaction-empty-cell">
                            Belum ada retur pembelian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $returns->links() }}
</section>

@include('components.verification-reject-dialog')
@endsection
