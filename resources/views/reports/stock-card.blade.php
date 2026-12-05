
@extends('layouts.app', ['title' => 'Kartu Stok'])

@section('content')

<style>
    /* =========================================
       FORM PEMILIHAN BARANG
    ========================================= */
    .stock-card-filter {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 18px;
    }

    .stock-card-filter label {
        width: 65%;
        max-width: 760px;
    }

    .stock-card-filter select {
        width: 100%;
        min-height: 48px;
        box-sizing: border-box;
    }

    .stock-card-filter button {
        min-width: 120px;
        margin-top: 2px;
    }

    @media (max-width: 768px) {
        .stock-card-filter label {
            width: 100%;
        }
    }

    /* =========================================
       LEGENDA BARANG MASUK DAN KELUAR
    ========================================= */
    .fifo-legend .fifo-dot-in {
        background-color: #168D8B !important;
    }

    .fifo-legend .fifo-dot-out {
        background-color: #D97706 !important;
    }

    /* =========================================
       WARNA HANYA UNTUK ANGKA KOLOM UNIT
    ========================================= */
    .fifo-card-table .fifo-incoming {
        color: #168D8B !important;
        font-weight: 600;
    }

    .fifo-card-table .fifo-outgoing {
        color: #D97706 !important;
        font-weight: 600;
    }

    /* =========================================
       RINCIAN PERSEDIAAN
    ========================================= */
    .fifo-layer-table th,
    .fifo-layer-table td {
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* Nomor biasa tanpa lingkaran */
    .fifo-layer-table .fifo-order {
        display: inline !important;
        width: auto !important;
        height: auto !important;
        min-width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        background: transparent !important;
        color: inherit !important;
        font-size: inherit !important;
        font-weight: inherit !important;
        line-height: inherit !important;
    }
</style>

<div class="toolbar">
    <div>
        <h1>Kartu Stok</h1>
        <p>Kartu stok menampilkan alur barang masuk, barang keluar, dan saldo persediaan.</p>
    </div>
</div>

{{-- FORM PILIH BARANG --}}
<form class="panel filter-form stock-card-filter" method="get">
    <label>
        Barang
        <select name="product_code" required>
            <option value="">Pilih barang</option>

            @foreach($products as $item)
                <option value="{{ $item->code }}"
                    @selected($product?->code === $item->code)>
                    {{ $item->name }} — {{ $item->code }}
                </option>
            @endforeach
        </select>
    </label>

    <button type="submit">Tampilkan</button>
</form>

@if($product)

    {{-- KARTU RINGKASAN --}}
    <section class="cards">

        <article class="metric-card">
            <small>Barang</small>
            <strong>{{ $product->name }}</strong>
            <span>{{ $product->code }} · {{ $product->category }}</span>
        </article>

        <article class="metric-card">
            <small>Saldo Stok</small>
            <strong>
                {{ number_format((float) $product->stock_quantity, 0, ',', '.') }}
            </strong>
            <span>Unit persediaan</span>
        </article>

        <article class="metric-card">
            <small>Nilai Persediaan</small>
            <strong>
                {{ $layerCostComplete
                    ? 'Rp '.number_format((float) $layerValue, 2, ',', '.')
                    : 'Belum lengkap' }}
            </strong>
            <span>
                {{ number_format($layerQuantity, 0, ',', '.') }} unit tersisa
            </span>
        </article>

    </section>

    {{-- PERINGATAN SALDO STOK --}}
    @if(abs((float) $product->stock_quantity - $layerQuantity) > 0.009)
        <div class="notice notice-warning">
            Saldo stok pada Master Barang berbeda dari jumlah persediaan.
            Periksa saldo awal dan transaksi sebelum menyetujui penjualan berikutnya.
        </div>
    @endif

    {{-- PERINGATAN BIAYA --}}
    @if($costIncomplete || ! $layerCostComplete)
        <div class="notice notice-warning">
            Sebagian biaya perolehan belum tersedia atau belum dapat ditelusuri
            ke persediaan. Nilai persediaan/HPP tersebut belum dapat dianggap final.
        </div>
    @endif

    {{-- =========================================
         KARTU STOK PER BARANG
    ========================================== --}}
    <section class="panel fifo-report-panel">

        <div class="fifo-report-heading">

            <div>
                <h2>Kartu Stok per Barang</h2>
                <p class="muted">
                    Mutasi barang masuk dan keluar ditampilkan pada baris terpisah
                    agar jumlah dan nilai persediaan mudah ditelusuri.
                </p>
            </div>

            <div class="fifo-legend">
                <span>
                    <i class="fifo-dot fifo-dot-in"></i>
                    Barang masuk
                </span>

                <span>
                    <i class="fifo-dot fifo-dot-out"></i>
                    Barang keluar
                </span>
            </div>

        </div>

        <div class="table-wrap fifo-table-wrap">

            <table class="fifo-card-table">

                <thead>
                    <tr>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Keterangan</th>
                        <th colspan="3">Pembelian / Barang Masuk</th>
                        <th colspan="3">Penjualan / Barang Keluar</th>
                        <th colspan="3">Persediaan</th>
                    </tr>

                    <tr>
                        <th>Unit</th>
                        <th>Harga/Unit (Rp)</th>
                        <th>Total (Rp)</th>

                        <th>Unit</th>
                        <th>Harga/Unit (Rp)</th>
                        <th>Total (Rp)</th>

                        <th>Unit</th>
                        <th>Harga/Unit (Rp)</th>
                        <th>Total (Rp)</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($movements as $movement)

                        @php
                            $isIncoming = $movement['incoming'] > 0;
                            $isOutgoing = $movement['outgoing'] > 0;
                        @endphp

                        <tr>

                            <td class="fifo-date">
                                {{ $movement['date']->format('d/m/Y') }}
                            </td>

                            {{-- KETERANGAN TETAP WARNA NORMAL --}}
                            <td class="fifo-description">
                                <strong>{{ $movement['type'] }}</strong>
                                <small>{{ $movement['reference'] }}</small>
                            </td>

                            {{-- BARANG MASUK: WARNA HANYA PADA UNIT --}}
                            <td class="fifo-number {{ $isIncoming ? 'fifo-incoming' : '' }}">
                                {{ $isIncoming
                                    ? number_format($movement['incoming'], 0, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- HARGA/UNIT TETAP WARNA NORMAL --}}
                            <td class="fifo-number">
                                {{ $isIncoming && $movement['unit_cost'] !== null
                                    ? number_format($movement['unit_cost'], 2, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- TOTAL TETAP WARNA NORMAL --}}
                            <td class="fifo-number">
                                {{ $isIncoming && $movement['value_in'] !== null
                                    ? number_format($movement['value_in'], 2, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- BARANG KELUAR: WARNA HANYA PADA UNIT --}}
                            <td class="fifo-number {{ $isOutgoing ? 'fifo-outgoing' : '' }}">
                                {{ $isOutgoing
                                    ? number_format($movement['outgoing'], 0, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- HARGA/UNIT TETAP WARNA NORMAL --}}
                            <td class="fifo-number">
                                {{ $isOutgoing && $movement['unit_cost'] !== null
                                    ? number_format($movement['unit_cost'], 2, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- TOTAL TETAP WARNA NORMAL --}}
                            <td class="fifo-number">
                                {{ $isOutgoing && $movement['value_out'] !== null
                                    ? number_format($movement['value_out'], 2, ',', '.')
                                    : '—' }}
                            </td>

                            {{-- SALDO PERSEDIAAN --}}
                            <td>
                                <div class="fifo-layer-lines">

                                    @forelse($movement['balance_layers'] as $layer)
                                        <span>
                                            {{ number_format($layer['quantity'], 0, ',', '.') }}
                                        </span>
                                    @empty
                                        <span>
                                            {{ number_format((float) $movement['balance_quantity'], 0, ',', '.') }}
                                        </span>
                                    @endforelse

                                </div>
                            </td>

                            <td>
                                <div class="fifo-layer-lines">

                                    @forelse($movement['balance_layers'] as $layer)
                                        <span>
                                            {{ $layer['unit_cost'] !== null
                                                ? number_format($layer['unit_cost'], 2, ',', '.')
                                                : 'Belum tersedia' }}
                                        </span>
                                    @empty
                                        <span>—</span>
                                    @endforelse

                                </div>
                            </td>

                            <td>
                                <div class="fifo-layer-lines">

                                    @forelse($movement['balance_layers'] as $layer)
                                        <span>
                                            {{ $layer['value'] !== null
                                                ? number_format($layer['value'], 2, ',', '.')
                                                : 'Belum tersedia' }}
                                        </span>
                                    @empty
                                        <span>
                                            {{ $movement['balance_value'] !== null
                                                ? number_format((float) $movement['balance_value'], 2, ',', '.')
                                                : 'Belum tersedia' }}
                                        </span>
                                    @endforelse

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="11" class="fifo-empty">
                                Belum ada saldo awal atau mutasi persediaan
                                terverifikasi untuk barang ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- TOTAL SALDO AKHIR --}}
        <div class="fifo-card-total">
            <strong>Saldo akhir persediaan</strong>

            <span>
                {{ number_format($layerQuantity, 0, ',', '.') }} unit
            </span>

            <span>
                {{ $layerCostComplete
                    ? 'Rp '.number_format((float) $layerValue, 2, ',', '.')
                    : 'Nilai biaya belum lengkap' }}
            </span>
        </div>

    </section>

    {{-- =========================================
         RINCIAN PERSEDIAAN YANG MASIH TERSEDIA
    ========================================== --}}
    <section class="panel fifo-report-panel">

        <h2>Rincian Persediaan yang Masih Tersedia</h2>

        <p class="muted">
            Rincian persediaan yang masih tersedia berdasarkan transaksi barang masuk.
        </p>

        <div class="table-wrap">

            <table class="fifo-layer-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal Masuk</th>
                        <th>Qty Awal</th>
                        <th>Sisa Qty</th>
                        <th>Harga/Unit (Rp)</th>
                        <th>Nilai Sisa (Rp)</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($fifoLayers as $index => $layer)

                        <tr>

                            <td>{{ $index + 1 }}</td>

                            <td>
                                {{ $layer->received_date->format('d/m/Y') }}
                            </td>

                            <td class="fifo-number">
                                {{ number_format((float) $layer->initial_quantity, 0, ',', '.') }}
                            </td>

                            <td class="fifo-number">
                                {{ number_format((float) $layer->remaining_quantity, 0, ',', '.') }}
                            </td>

                            <td class="fifo-number">
                                {{ $layer->unit_cost !== null
                                    ? number_format((float) $layer->unit_cost, 2, ',', '.')
                                    : 'Belum tersedia' }}
                            </td>

                            <td class="fifo-number">
                                {{ $layer->unit_cost !== null
                                    ? number_format(
                                        (float) $layer->remaining_quantity * (float) $layer->unit_cost,
                                        2,
                                        ',',
                                        '.'
                                    )
                                    : 'Belum tersedia' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="fifo-empty">
                                Belum ada layer FIFO. Kartu stok tetap tersedia
                                dengan saldo 0 sampai ada saldo awal atau transaksi barang masuk.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

@elseif($products->isEmpty())

    <section class="panel">
        Belum ada master barang. Tambahkan barang melalui Master Data Barang
        agar kartu stok dapat ditampilkan.
    </section>

@else

    <section class="panel">
        Barang yang dipilih tidak ditemukan. Silakan pilih barang lain.
    </section>

@endif

@endsection
