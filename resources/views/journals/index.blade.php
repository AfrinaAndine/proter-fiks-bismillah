@extends('layouts.app', ['title' => 'Jurnal Umum'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Jurnal Umum</h1>
        <p>Catatan debit dan kredit dari transaksi yang telah diverifikasi.</p>
    </div>
    <div class="report-shortcuts">
        <a href="{{ route('reports.general-ledger') }}"><x-vogile-icon name="book-text"/> Buku Besar</a>
        <a href="{{ route('reports.income-statement') }}"><x-vogile-icon name="chart-no-axes-combined"/> Laporan Laba Rugi</a>
        <a href="{{ route('reports.balance-sheet') }}"><x-vogile-icon name="scale"/> Laporan Posisi Keuangan</a>
    </div>
</div>


<div class="notice tax-journal-notice">
    <strong>Pencatatan PPN:</strong>
    PPN Masukan dan PPN Keluaran ditampilkan sebagai baris akun tersendiri pada jurnal umum. Untuk retur, nilai PPN dihitung dari DPP barang yang diretur.
</div>

@if(! $journalConfigurationReady)
    <div class="notice error-notice">
        <strong>Konfigurasi jurnal belum lengkap.</strong>
        <p>Periksa <code>config/vogile_journal.php</code> dan pastikan akun yang dirujuk tersedia serta berstatus aktif pada Master COA.</p>
    </div>
@endif

<form class="panel filter-form journal-filter" method="get">
    <label>Dari tanggal
        <input type="date" lang="id" name="from" value="{{ $filters['from'] ?? '' }}">
    </label>
    <label>Sampai tanggal
        <input type="date" lang="id" name="to" value="{{ $filters['to'] ?? '' }}">
    </label>
    <div class="filter-actions">
        <button type="submit">Tampilkan</button>
        <a class="button button-outline" href="{{ route('journals.index') }}">Reset</a>
    </div>
</form>

<section class="panel journal-panel">
    <div class="report-heading journal-report-heading">
        <span class="journal-record-label">Jurnal yang Tercatat</span>
        <h2>Jurnal Umum</h2>
        <h3>PT Inti Sukses Sumatera</h3>
        <p>
            Periode:
            @if(!empty($filters['from']) || !empty($filters['to']))
                {{ !empty($filters['from']) ? \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') : 'Awal' }}
                s.d.
                {{ !empty($filters['to']) ? \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') : 'Sekarang' }}
            @else
                Seluruh Periode
            @endif
        </p>
    </div>

    <div class="journal-summary">
        <span>Total Debit <strong>Rp {{ number_format($totalDebit, 2, ',', '.') }}</strong></span>
        <span>Total Kredit <strong>Rp {{ number_format($totalCredit, 2, ',', '.') }}</strong></span>
        <span>Selisih <strong>Rp {{ number_format(abs($totalDebit - $totalCredit), 2, ',', '.') }}</strong></span>
    </div>

    @if($balanceCheckApplicable && $isBalanced)
        <div class="notice">Total debit dan kredit seimbang.</div>
    @elseif($balanceCheckApplicable)
        <div class="notice error-notice">Total debit dan kredit belum seimbang. Periksa jurnal sumber sebelum laporan digunakan.</div>
    @endif

    <div class="table-responsive journal-table-wrap">
        <table class="journal-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama Akun</th>
                    <th>Referensi</th>
                    <th>Keterangan</th>
                    <th>Debet</th>
                    <th>Kredit</th>
                </tr>
            </thead>
            <tbody>
                @php($previousSource = null)
                @php($sourceLabels = [
                    'purchase' => 'Pembelian',
                    'sale_revenue' => 'Penjualan',
                    'sale_hpp' => 'Penjualan',
                    'purchase_return' => 'Retur Pembelian',
                    'sale_return' => 'Retur Penjualan',
                    'sale_return_hpp' => 'Retur Penjualan',
                    'payable_payment' => 'Pembayaran Utang',
                    'receivable_payment' => 'Pembayaran Piutang',
                    'operational_expense' => 'Beban Operasional',
                    'tax_transaction' => 'Transaksi Pajak',
                ])
                @forelse($entries as $entry)
                    @php($currentSource = in_array($entry->source_type, ['sale_revenue', 'sale_hpp'], true)
                        ? 'sale|'.$entry->source_id
                        : (in_array($entry->source_type, ['sale_return', 'sale_return_hpp'], true)
                            ? 'sale_return|'.$entry->source_id
                            : $entry->source_type.'|'.$entry->source_id))
                    <tr>
                        <td>{{ $currentSource !== $previousSource ? $entry->entry_date->format('d-M') : '' }}</td>
                        <td><span class="{{ (float) $entry->credit > 0 ? 'journal-account-credit' : 'journal-account-debit' }}">{{ $entry->account?->name ?? 'Akun tidak ditemukan' }}</span></td>
                        <td>{{ $entry->account_code }}</td>
                        <td>{{ $sourceLabels[$entry->source_type] ?? \Illuminate\Support\Str::headline($entry->source_type) }} · {{ $entry->source_id }}</td>
                        <td class="journal-money journal-debit">
                            {{ (float) $entry->debit > 0 ? 'Rp '.number_format((float) $entry->debit, 2, ',', '.') : '' }}
                        </td>
                        <td class="journal-money journal-credit">
                            {{ (float) $entry->credit > 0 ? 'Rp '.number_format((float) $entry->credit, 2, ',', '.') : '' }}
                        </td>
                    </tr>
                    @php($previousSource = $currentSource)
                @empty
                    <tr><td colspan="6" class="empty-state">Belum ada jurnal untuk filter yang dipilih.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4">Total</th>
                    <th class="journal-money">Rp {{ number_format($totalDebit, 2, ',', '.') }}</th>
                    <th class="journal-money">Rp {{ number_format($totalCredit, 2, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    {{ $entries->links() }}
</section>
@endsection
