@extends('layouts.app', ['title' => $product->exists ? 'Ubah Barang' : 'Tambah Barang'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $product->exists ? 'Ubah Barang' : 'Tambah Barang' }}</h1>
        <p>Kode barang dibuat otomatis. Saldo awal hanya diisi saat barang pertama kali dibuat dan tidak dapat diubah setelah disimpan.</p>
    </div>
    <a href="{{ route('products.index') }}">Kembali</a>
</div>

<form class="panel form" method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if($product->exists)
        @method('PUT')
        <label>Kode Barang
            <input value="{{ $product->code }}" readonly aria-readonly="true">
            <small>Kode barang hanya dapat dilihat dan tidak dapat diubah.</small>
        </label>
    @endif

    <label>Nama Barang
        <input name="name" value="{{ old('name', $product->name) }}" required maxlength="255">
        @error('name')<small class="error">{{ $message }}</small>@enderror
    </label>

    <label>Kategori Barang
        <select name="category" required>
            @foreach(['Food', 'Non Food', 'Oreka'] as $category)
                <option value="{{ $category }}" @selected(old('category', $product->category ?? 'Food') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        @error('category')<small class="error">{{ $message }}</small>@enderror
    </label>


    <label>Satuan Barang
        <input name="unit" value="{{ old('unit', $product->unit) }}" maxlength="40" placeholder="Contoh: PCS, BOX, KG">
        @error('unit')<small class="error">{{ $message }}</small>@enderror
    </label>

    <label>Harga Jual Satuan (Rp)
        <input type="number" name="unit_price" min="0.01" step="0.01" value="{{ old('unit_price', $product->exists ? $product->unit_price : '') }}" required>
    </label>

    <label>Pengaturan Pajak / PPN
        <select name="tax_id">
            <option value="">Non-PPN / Tanpa Pajak</option>
            @foreach($taxes as $tax)
                <option value="{{ $tax->id }}" data-rate="{{ $tax->rate }}" @selected((string) old('tax_id', $product->tax_id) === (string) $tax->id)>
                    {{ $tax->name }} ({{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%)
                </option>
            @endforeach
        </select>
        <small>Tarif dan status PPN mengikuti Master Data Pajak.</small>
        @error('tax_id')<small class="error">{{ $message }}</small>@enderror
    </label>

    @if(!$product->exists)
        <div class="form-section-heading">
            <h2>Saldo Awal Persediaan (FIFO)</h2>
            <p>Saldo awal dicatat sebagai layer FIFO pertama. Jika jumlah awal lebih dari nol, tanggal saldo awal dan harga perolehan per unit wajib diisi.</p>
        </div>

        <label>Jumlah Stok Awal
            <input type="number" id="opening-stock-quantity" name="opening_stock_quantity" min="0" step="0.01" value="{{ old('opening_stock_quantity', '0') }}" required>
        </label>

        <label>Tanggal Saldo Awal
            <input type="date" id="opening-stock-date" name="opening_stock_date" value="{{ old('opening_stock_date') }}">
            <small>Gunakan tanggal saldo persediaan awal yang sebenarnya.</small>
        </label>

        <label>Harga Perolehan Awal per Unit (Rp)
            <input type="number" name="opening_unit_cost" min="0" step="0.000001" value="{{ old('opening_unit_cost') }}">
            <small>Isi berdasarkan biaya perolehan persediaan awal, bukan harga jual.</small>
        </label>
    @else
        <div class="form-section-heading">
            <h2>Informasi Persediaan (Read-only)</h2>
            <p>Saldo awal tidak dapat diubah setelah barang dibuat. Saldo saat ini hanya berubah melalui pembelian, penjualan, dan retur yang telah disetujui.</p>
        </div>

        <label>Saldo Awal
            <input value="{{ number_format((float) $product->opening_stock_quantity, 2, ',', '.') }}" readonly aria-readonly="true">
        </label>

        <label>Tanggal Saldo Awal
            <input value="{{ $product->opening_stock_date?->format('d-m-Y') ?? '—' }}" readonly aria-readonly="true">
        </label>

        <label>Harga Perolehan Awal per Unit
            <input value="{{ $product->opening_unit_cost !== null ? 'Rp '.number_format((float) $product->opening_unit_cost, 6, ',', '.') : '—' }}" readonly aria-readonly="true">
        </label>

        <label>Saldo Stok Saat Ini
            <input value="{{ number_format((float) $product->stock_quantity, 2, ',', '.') }}" readonly aria-readonly="true">
        </label>
    @endif

    <button>Simpan</button>
</form>
@if(!$product->exists)
<script>
(() => {
    const quantity = document.getElementById('opening-stock-quantity');
    const date = document.getElementById('opening-stock-date');
    const updateDateMaximum = () => {
        if (Number(quantity.value) > 0) date.max = @json(now()->toDateString());
        else date.removeAttribute('max');
    };
    quantity.addEventListener('input', updateDateMaximum);
    updateDateMaximum();
})();
</script>
@endif
@endsection
