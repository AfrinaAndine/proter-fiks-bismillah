
@extends('layouts.app', ['title' => $product->exists ? 'Ubah Barang' : 'Tambah Barang'])

@section('content')

<style>
    /* =====================================
       FORM MASTER BARANG
    ===================================== */

    #product-form-page .product-form {
        display: block;
        padding: 28px;
    }

    #product-form-page .product-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 24px;
        align-items: start;
    }

    #product-form-page .product-form-grid > label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        margin: 0;
    }

    #product-form-page input,
    #product-form-page select {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    #product-form-page .form-section-heading {
        grid-column: 1 / -1;
        margin-top: 12px;
        padding: 18px 20px;
        border-radius: 12px;
        background: #f0f7f6;
        border-left: 4px solid #198f8b;
    }

    #product-form-page .form-section-heading h2 {
        margin: 0 0 6px;
        font-size: 17px;
    }

    #product-form-page .form-section-heading p {
        margin: 0;
        font-size: 13px;
        color: #718096;
    }

    #product-form-page .product-form-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 12px;
    }

    /* Hilangkan tombol spinner input angka */
    #product-form-page input[type="number"]::-webkit-inner-spin-button,
    #product-form-page input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    #product-form-page input[type="number"] {
        appearance: textfield;
        -moz-appearance: textfield;
    }

    #product-form-page .readonly-field {
        background: #f3f5f7;
        cursor: not-allowed;
    }

    #product-form-page .error {
        color: #dc3545;
        font-size: 12px;
    }

    @media (max-width: 768px) {
        #product-form-page .product-form-grid {
            grid-template-columns: 1fr;
        }

        #product-form-page .form-section-heading,
        #product-form-page .product-form-actions {
            grid-column: 1;
        }

        #product-form-page .product-form {
            padding: 18px;
        }
    }
</style>

<div id="product-form-page">

    {{-- HEADER --}}
    <div class="toolbar">
        <div>
            <h1>{{ $product->exists ? 'Ubah Barang' : 'Tambah Barang' }}</h1>
            <p>
                Kode barang dibuat otomatis. Saldo awal hanya diisi saat barang
                pertama kali dibuat dan tidak dapat diubah setelah disimpan.
            </p>
        </div>

        <a href="{{ route('products.index') }}">Kembali</a>
    </div>

    {{-- FORM BARANG --}}
    <form
        id="product-form"
        class="panel product-form"
        method="post"
        action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
    >
        @csrf

        @if($product->exists)
            @method('PUT')
        @endif

        <div class="product-form-grid">

            {{-- KODE BARANG --}}
            @if($product->exists)
                <label>
                    Kode Barang
                    <input
                        class="readonly-field"
                        value="{{ $product->code }}"
                        readonly
                        aria-readonly="true"
                    >
                    <small>Kode barang hanya dapat dilihat dan tidak dapat diubah.</small>
                </label>
            @endif

            {{-- NAMA BARANG --}}
            <label>
                Nama Barang
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $product->name) }}"
                    required
                    maxlength="255"
                >

                @error('name')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- KATEGORI --}}
            <label>
                Kategori Barang
                <select name="category" required>
                    <option value="" @selected(old('category', $product->category) === null || old('category', $product->category) === '')>-- Pilih Kategori --</option>
                    @foreach(['Food', 'Non Food', 'Oreka'] as $category)
                        <option
                            value="{{ $category }}"
                            @selected(old('category', $product->category) === $category)
                        >
                            {{ $category }}
                        </option>
                    @endforeach
                </select>

                @error('category')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- SATUAN --}}
            <label>
                Satuan Barang
                <input
                    type="text"
                    name="unit"
                    value="{{ old('unit', $product->unit) }}"
                    maxlength="255"
                    list="unit-options"
                    autocomplete="off"
                    placeholder="Pilih satuan: PCS, BOX, KG, ..."
                >
                <datalist id="unit-options">
                    @foreach(\App\Http\Requests\StoreProductRequest::availableUnits() as $unitOption)
                        <option value="{{ $unitOption }}">
                    @endforeach
                </datalist>

                @error('unit')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- HARGA JUAL --}}
            <label>
                Harga Jual Satuan (Rp)

                <input
                    type="text"
                    id="unit_price_display"
                    inputmode="decimal"
                    autocomplete="off"
                    placeholder="Contoh: 12.500,50"
                    value="{{ number_format((float) old('unit_price', $product->unit_price ?? 0), 2, ',', '.') }}"
                    required
                >

                <input
                    type="hidden"
                    name="unit_price"
                    id="unit_price"
                    value="{{ old('unit_price', $product->unit_price ?? 0) }}"
                >

                @error('unit_price')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- PENGATURAN PAJAK --}}
            <label>
                Pengaturan Pajak / PPN

                @php
                    $selectedTax = (string) old('tax_id', $product->exists ? ($product->tax_id ?? 'non_ppn') : $product->tax_id);
                @endphp
                <select name="tax_id">
                    <option value="" @selected($selectedTax === '')>-- Pilih Pajak --</option>
                    <option value="non_ppn" data-rate="0" @selected($selectedTax === 'non_ppn')>Non-PPN / Tanpa Pajak</option>

                    @foreach($taxes as $tax)
                        <option
                            value="{{ $tax->id }}"
                            data-rate="{{ $tax->rate }}"
                            @selected($selectedTax === (string) $tax->id)
                        >
                            {{ $tax->name }}
                            ({{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%)
                        </option>
                    @endforeach
                </select>

                <small>Tarif dan status PPN mengikuti Master Data Pajak.</small>

                @error('tax_id')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- SALDO AWAL FIFO --}}
            @if(!$product->exists)

                <div class="form-section-heading">
                    <h2>Saldo Awal Persediaan (FIFO)</h2>
                    <p>
                        Saldo awal dicatat sebagai layer FIFO pertama.
                        Jika jumlah awal lebih dari nol, tanggal saldo awal
                        dan harga perolehan per unit wajib diisi.
                    </p>
                </div>

                <label>
                    Jumlah Stok Awal

                    <input
                        type="number"
                        id="opening-stock-quantity"
                        name="opening_stock_quantity"
                        step="any"
                        value="{{ old('opening_stock_quantity', '0') }}"
                    >

                    @error('opening_stock_quantity')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>
                    Tanggal Saldo Awal

                    <input
                        type="date"
                        lang="id"
                        id="opening-stock-date"
                        name="opening_stock_date"
                        value="{{ old('opening_stock_date') }}"
                    >

                    <small>Gunakan tanggal saldo persediaan awal yang sebenarnya.</small>

                    @error('opening_stock_date')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

                <label>
                    Harga Perolehan Awal per Unit (Rp)

                    <input
                        type="text"
                        id="opening_unit_cost_display"
                        inputmode="decimal"
                        autocomplete="off"
                        placeholder="Contoh: 10.000,50"
                        value="{{ old('opening_unit_cost') !== null && old('opening_unit_cost') !== '' ? number_format((float) old('opening_unit_cost'), 2, ',', '.') : '' }}"
                    >

                    <input
                        type="hidden"
                        name="opening_unit_cost"
                        id="opening_unit_cost"
                        value="{{ old('opening_unit_cost') }}"
                    >

                    <small>Isi berdasarkan biaya perolehan persediaan awal, bukan harga jual.</small>

                    @error('opening_unit_cost')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </label>

            @else

                <div class="form-section-heading">
                    <h2>Informasi Persediaan (Read-only)</h2>
                    <p>
                        Saldo awal tidak dapat diubah setelah barang dibuat.
                        Saldo saat ini hanya berubah melalui pembelian,
                        penjualan, dan retur yang telah disetujui.
                    </p>
                </div>

                <label>
                    Saldo Awal
                    <input
                        class="readonly-field"
                        value="{{ number_format((float) $product->opening_stock_quantity, 0, ',', '.') }}"
                        readonly
                    >
                </label>

                <label>
                    Tanggal Saldo Awal
                    <input
                        class="readonly-field"
                        value="{{ $product->opening_stock_date?->format('d-m-Y') ?? '—' }}"
                        readonly
                    >
                </label>

                <label>
                    Harga Perolehan Awal per Unit
                    <input
                        class="readonly-field"
                        value="{{ $product->opening_unit_cost !== null ? 'Rp '.number_format((float) $product->opening_unit_cost, 6, ',', '.') : '—' }}"
                        readonly
                    >
                </label>

                <label>
                    Saldo Stok Saat Ini
                    <input
                        class="readonly-field"
                        value="{{ number_format((float) $product->stock_quantity, 0, ',', '.') }}"
                        readonly
                    >
                </label>

            @endif

            {{-- TOMBOL SIMPAN --}}
            <div class="product-form-actions">
                <button type="submit" class="button">
                    {{ $product->exists ? 'Simpan Perubahan' : 'Simpan Barang' }}
                </button>
            </div>

        </div>
    </form>

</div>

{{-- FORMAT HARGA INDONESIA --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    function parseIndonesianNumber(value) {
        if (!value) return '';

        let cleaned = String(value).replace(/[^\d,.-]/g, '');

        // Titik sebagai pemisah ribuan dan koma sebagai desimal.
        cleaned = cleaned.replace(/\./g, '').replace(',', '.');

        const number = Number(cleaned);

        return Number.isFinite(number) ? String(number) : '';
    }

    function formatNumber(value, maximumDecimals = 2) {
        if (value === '' || value === null) return '';

        const number = Number(value);

        if (!Number.isFinite(number)) return '';

        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: maximumDecimals
        }).format(number);
    }

    function setupCurrencyInput(displayId, hiddenId, maximumDecimals = 2) {
        const display = document.getElementById(displayId);
        const hidden = document.getElementById(hiddenId);

        if (!display || !hidden) return;

        const initialValue = hidden.value;

        if (initialValue !== '') {
            display.value = formatNumber(initialValue, maximumDecimals);
        }

        display.addEventListener('input', function () {
            hidden.value = parseIndonesianNumber(display.value);
        });

        display.addEventListener('blur', function () {
            hidden.value = parseIndonesianNumber(display.value);
            display.value = formatNumber(hidden.value, maximumDecimals);
        });
    }

    setupCurrencyInput('unit_price_display', 'unit_price', 2);

    setupCurrencyInput('opening_unit_cost_display', 'opening_unit_cost', 6);

    const openingStockQuantity = document.getElementById('opening-stock-quantity');
    const openingStockDate = document.getElementById('opening-stock-date');
    const openingUnitCostDisplay = document.getElementById('opening_unit_cost_display');
    const today = @json(now()->toDateString());

    if (openingStockQuantity && openingStockDate) {
        const updateOpeningStockDateConstraints = function () {
            const hasOpeningStock = Number(openingStockQuantity.value) > 0;
            if (hasOpeningStock) {
                openingStockDate.max = today;
            } else {
                openingStockDate.removeAttribute('max');
            }
        };

        openingStockQuantity.addEventListener('input', updateOpeningStockDateConstraints);
        updateOpeningStockDateConstraints();
    }

    document.getElementById('product-form').addEventListener('submit', function () {

        const unitPriceDisplay = document.getElementById('unit_price_display');
        const unitPrice = document.getElementById('unit_price');

        if (unitPriceDisplay && unitPrice) {
            unitPrice.value = parseIndonesianNumber(unitPriceDisplay.value);
        }

        const costDisplay = document.getElementById('opening_unit_cost_display');
        const cost = document.getElementById('opening_unit_cost');

        if (costDisplay && cost) {
            cost.value = parseIndonesianNumber(costDisplay.value);
        }

    });

});
</script>

@endsection
