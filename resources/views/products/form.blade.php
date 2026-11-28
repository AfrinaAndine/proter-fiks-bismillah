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
        <input name="category" value="{{ old('category', $product->category) }}" required maxlength="120" placeholder="Masukkan kategori barang">
        @error('category')<small class="error">{{ $message }}</small>@enderror
    </label>


    <label>Satuan Barang
        <input name="unit" value="{{ old('unit', $product->unit) }}" maxlength="40" placeholder="Contoh: PCS, BOX, KG">
        @error('unit')<small class="error">{{ $message }}</small>@enderror
    </label>

    <label>Harga Jual Satuan (Rp)
        <input type="number" name="unit_price" min="0" step="0.01" value="{{ old('unit_price', $product->unit_price ?? 0) }}" required>
        @error('unit_price')<small class="error">{{ $message }}</small>@enderror
    </label>

    @if(!$product->exists)
        <div class="form-section-heading">
            <h2>Saldo Awal Persediaan (FIFO)</h2>
            <p>Saldo awal dicatat sebagai layer FIFO pertama. Jika jumlah awal lebih dari nol, tanggal saldo awal dan harga perolehan per unit wajib diisi.</p>
        </div>

        <label>Jumlah Stok Awal
            <input type="number" name="opening_stock_quantity" min="0" step="0.01" value="{{ old('opening_stock_quantity', '0') }}" required>
            @error('opening_stock_quantity')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>Tanggal Saldo Awal
            <input type="date" name="opening_stock_date" value="{{ old('opening_stock_date') }}">
            <small>Gunakan tanggal saldo persediaan awal yang sebenarnya.</small>
            @error('opening_stock_date')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>Harga Perolehan Awal per Unit (Rp)
            <input type="number" name="opening_unit_cost" min="0" step="0.000001" value="{{ old('opening_unit_cost') }}">
            <small>Isi berdasarkan biaya perolehan persediaan awal, bukan harga jual.</small>
            @error('opening_unit_cost')<small class="error">{{ $message }}</small>@enderror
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
@endsection
