@extends('layouts.app', ['title' => 'Kartu Stok FIFO'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Kartu Stok FIFO</h1>
        <p>Kartu stok tersedia untuk setiap barang, termasuk sebelum ada pembelian. Saldo awal berasal dari Master Data Barang; pembelian dan retur berasal dari transaksi yang disetujui.</p>
    </div>
</div>

<form class="panel filter-form" method="get">
    <label>Barang
        <select name="product_code" required>
            <option value="">Pilih barang</option>
            @foreach($products as $item)
                <option value="{{ $item->code }}" @selected($product?->code === $item->code)>{{ $item->name }} — {{ $item->code }}</option>
            @endforeach
        </select>
    </label>
    <button>Tampilkan</button>
</form>

@if($product)
    <section class="cards">
        <article class="metric-card"><small>Barang</small><strong>{{ $product->name }}</strong><span>{{ $product->code }} · {{ $product->category }}</span></article>
        <article class="metric-card"><small>Saldo Stok</small><strong>{{ number_format((float) $product->stock_quantity, 2, ',', '.') }}</strong><span>Unit persediaan</span></article>
        <article class="metric-card"><small>Nilai Persediaan FIFO</small><strong>{{ $layerCostComplete ? 'Rp '.number_format((float) $layerValue, 2, ',', '.') : 'Belum lengkap' }}</strong><span>{{ number_format($layerQuantity, 2, ',', '.') }} unit pada layer tersisa</span></article>
    </section>

    @if(abs((float) $product->stock_quantity - $layerQuantity) > 0.009)
        <div class="notice notice-warning">Saldo stok pada Master Barang berbeda dari jumlah sisa layer FIFO. Periksa saldo awal dan transaksi sebelum menyetujui penjualan berikutnya.</div>
    @endif
    @if($costIncomplete || ! $layerCostComplete)
        <div class="notice notice-warning">Sebagian biaya perolehan belum tersedia atau belum dapat ditelusuri ke layer FIFO. Nilai persediaan/HPP tersebut belum dapat dianggap final.</div>
    @endif

    <section class="panel">
        <h2>Kartu Stok per Barang — Metode FIFO</h2>
        <p class="muted">Layer persediaan ditampilkan satu per satu. Barang keluar mengambil biaya dari layer tertua terlebih dahulu. Retur pembelian mengurangi layer faktur asal; retur penjualan mengembalikan biaya ke layer asal penjualan.</p>
        <div class="table-wrap">
            <table class="fifo-card-table">
                <thead>
                    <tr>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Keterangan</th>
                        <th colspan="3">Pembelian / Barang Masuk</th>
                        <th colspan="3">Harga Pokok Penjualan / Barang Keluar</th>
                        <th colspan="3">Persediaan (Layer FIFO)</th>
                    </tr>
                    <tr>
                        <th>Unit</th><th>Harga/Unit (Rp)</th><th>Total Harga (Rp)</th>
                        <th>Unit</th><th>Harga/Unit (Rp)</th><th>Total Harga (Rp)</th>
                        <th>Unit</th><th>Harga/Unit (Rp)</th><th>Total Harga (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td>{{ $movement['date']->format('d M Y') }}</td>
                        <td class="fifo-description">
                            <strong>{{ $movement['type'] }}</strong>
                            <small>{{ $movement['reference'] }}</small>
                        </td>
                        <td>{{ $movement['incoming'] > 0 ? number_format($movement['incoming'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $movement['incoming'] > 0 && $movement['unit_cost'] !== null ? number_format($movement['unit_cost'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $movement['incoming'] > 0 && $movement['value_in'] !== null ? number_format($movement['value_in'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $movement['outgoing'] > 0 ? number_format($movement['outgoing'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $movement['outgoing'] > 0 && $movement['unit_cost'] !== null ? number_format($movement['unit_cost'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $movement['outgoing'] > 0 && $movement['value_out'] !== null ? number_format($movement['value_out'], 2, ',', '.') : '—' }}</td>
                        <td>
                            <div class="fifo-layer-lines">
                                @forelse($movement['balance_layers'] as $layer)
                                    <span>{{ number_format($layer['quantity'], 2, ',', '.') }}</span>
                                @empty
                                    <span>{{ number_format((float) $movement['balance_quantity'], 2, ',', '.') }}</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <div class="fifo-layer-lines">
                                @forelse($movement['balance_layers'] as $layer)
                                    <span>{{ $layer['unit_cost'] !== null ? number_format($layer['unit_cost'], 2, ',', '.') : 'Belum tersedia' }}</span>
                                @empty
                                    <span>—</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <div class="fifo-layer-lines">
                                @forelse($movement['balance_layers'] as $layer)
                                    <span>{{ $layer['value'] !== null ? number_format($layer['value'], 2, ',', '.') : 'Belum tersedia' }}</span>
                                @empty
                                    <span>{{ $movement['balance_value'] !== null ? number_format((float) $movement['balance_value'], 2, ',', '.') : 'Belum tersedia' }}</span>
                                @endforelse
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11">Belum ada saldo awal atau mutasi persediaan terverifikasi untuk barang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="fifo-card-total">
            <strong>Saldo akhir berdasarkan layer FIFO</strong>
            <span>{{ number_format($layerQuantity, 2, ',', '.') }} unit</span>
            <span>{{ $layerCostComplete ? 'Rp '.number_format((float) $layerValue, 2, ',', '.') : 'Nilai biaya belum lengkap' }}</span>
        </div>
    </section>

    <section class="panel">
        <h2>Rincian Layer FIFO yang Masih Tersedia</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Urutan FIFO</th><th>Sumber Layer</th><th>Tanggal Masuk</th><th>Qty Awal</th><th>Sisa Qty</th><th>Harga/Unit (Rp)</th><th>Nilai Sisa (Rp)</th></tr></thead>
                <tbody>
                @forelse($fifoLayers as $index => $layer)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $layer->source_type === 'opening' ? 'Saldo Awal Master Barang' : ($layer->purchase_invoice_number ?? '—') }}</td>
                        <td>{{ $layer->received_date->format('d M Y') }}</td>
                        <td>{{ number_format((float) $layer->initial_quantity, 2, ',', '.') }}</td>
                        <td>{{ number_format((float) $layer->remaining_quantity, 2, ',', '.') }}</td>
                        <td>{{ $layer->unit_cost !== null ? number_format((float) $layer->unit_cost, 2, ',', '.') : 'Belum tersedia' }}</td>
                        <td>{{ $layer->unit_cost !== null ? number_format((float) $layer->remaining_quantity * (float) $layer->unit_cost, 2, ',', '.') : 'Belum tersedia' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada layer FIFO. Kartu stok tetap tersedia dengan saldo 0,00 sampai ada saldo awal atau transaksi barang masuk.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@elseif($products->isEmpty())
    <section class="panel">Belum ada master barang. Tambahkan barang melalui Master Data Barang agar kartu stok dapat ditampilkan.</section>
@else
    <section class="panel">Barang yang dipilih tidak ditemukan. Silakan pilih barang lain.</section>
@endif
@endsection
