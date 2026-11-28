@extends('layouts.app', ['title' => 'Input Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Pembelian</h1>
        <p>PPN dihitung otomatis sebesar 11% setelah diskon. Diskon dan biaya angkut dapat diisi sesuai dokumen pembelian.</p>
    </div>
    <a class="button button-outline" href="{{ route('purchases.index') }}">Kembali</a>
</div>

<form class="panel form transaction-form" method="post" enctype="multipart/form-data" action="{{ route('purchases.store') }}" id="purchase-form">
    @csrf

    <div class="form-grid">
        <label>Tanggal Pembelian
            <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
        </label>
        <label>Supplier
            <select name="supplier_code" required>
                <option value="">Pilih supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->supplier_code }}" @selected(old('supplier_code') === $supplier->supplier_code)>
                        {{ $supplier->name }} — {{ $supplier->supplier_code }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>Jenis Pembelian
            <select name="payment_type" required>
                <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>Tunai</option>
                <option value="credit" @selected(old('payment_type') === 'credit')>Kredit</option>
            </select>
        </label>
        <label>Biaya Angkut (Rp)
            <input type="number" name="shipping_cost" id="shipping-cost" min="0" step="0.01" value="{{ old('shipping_cost', 0) }}">
        </label>
        <label class="span-2">Diskon Pembelian (Rp)
            <input type="number" name="purchase_discount" id="purchase-discount" min="0" step="0.01" value="{{ old('purchase_discount', 0) }}">
            <small>Diskon nominal untuk seluruh transaksi pembelian.</small>
            @error('purchase_discount')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label class="span-2">Upload Dokumen Struk / Faktur Pemasok
            <input type="file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
            <small>Opsional. Format PDF, JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 10 MB.</small>
            @error('receipt_file')<small class="error">{{ $message }}</small>@enderror
        </label>
    </div>

    <div class="form-section-heading">
        <h2>Detail Barang</h2>
        <p>Masukkan kuantitas dan harga beli per satuan sesuai faktur pemasok.</p>
    </div>

    <div id="purchase-items" class="repeat-rows"></div>

    <template id="purchase-item-template">
        <div class="repeat-row transaction-item-row">
            <label>Barang
                <select name="items[__INDEX__][product_code]" class="item-product" required>
                    <option value="">Pilih barang</option>
                    @foreach($products as $product)
                        <option value="{{ $product->code }}" data-unit="{{ $product->unit }}">
                            {{ $product->name }} — {{ $product->code }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Jumlah
                <input type="number" name="items[__INDEX__][quantity]" class="item-quantity" min="0.01" step="0.01" required>
            </label>
            <label>Harga Beli Satuan (Rp)
                <input type="number" name="items[__INDEX__][unit_price]" class="item-price" min="0" step="0.01" required>
            </label>
            <div class="item-row-footer">
                <small class="item-subtotal">Subtotal: Rp 0,00</small>
                <button type="button" class="button button-outline remove-item">Hapus Baris</button>
            </div>
        </div>
    </template>

    <button type="button" class="button secondary" id="add-purchase-item">Tambah Barang</button>

    <div class="transaction-summary">
        <div><span>Subtotal Barang</span><strong id="purchase-subtotal">Rp 0,00</strong></div>
        <div><span>Biaya Angkut</span><strong id="purchase-shipping-value">Rp 0,00</strong></div>
        <div><span>Diskon</span><strong id="purchase-discount-value">Rp 0,00</strong></div>
        <div><span>Dasar Pengenaan Pajak (DPP)</span><strong id="purchase-dpp">Rp 0,00</strong></div>
        <div><span>PPN 11% (otomatis)</span><strong id="purchase-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Pembelian</span><strong id="purchase-total">Rp 0,00</strong></div>
        <small>Perhitungan sementara menganggap biaya angkut masuk ke dasar pengenaan PPN. Total akhir dihitung ulang oleh server.</small>
        <p class="error" id="purchase-discount-warning" hidden>Diskon tidak boleh melebihi subtotal barang ditambah biaya angkut.</p>
    </div>

    <div class="form-actions">
        <button type="submit" id="submit-purchase">Simpan Pengajuan Pembelian</button>
    </div>
</form>

<script>
(() => {
    const root = document.getElementById('purchase-items');
    const template = document.getElementById('purchase-item-template');
    const addButton = document.getElementById('add-purchase-item');
    const discountInput = document.getElementById('purchase-discount');
    const shippingInput = document.getElementById('shipping-cost');
    const warning = document.getElementById('purchase-discount-warning');
    const submitButton = document.getElementById('submit-purchase');
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow() {
        const index = root.querySelectorAll('.transaction-item-row').length;
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replaceAll('__INDEX__', String(index));
        });
        root.appendChild(fragment);
        recalculate();
    }

    function recalculate() {
        let subtotal = 0;
        root.querySelectorAll('.transaction-item-row').forEach((row) => {
            const quantity = Math.max(0, Number(row.querySelector('.item-quantity').value || 0));
            const price = Math.max(0, Number(row.querySelector('.item-price').value || 0));
            const lineTotal = quantity * price;
            subtotal += lineTotal;
            row.querySelector('.item-subtotal').textContent = `Subtotal: ${money.format(lineTotal)}`;
        });

        const shipping = Math.max(0, Number(shippingInput.value || 0));
        const discount = Math.max(0, Number(discountInput.value || 0));
        const beforeDiscount = subtotal + shipping;
        const invalidDiscount = discount > beforeDiscount + 0.00001;
        const dpp = Math.max(0, beforeDiscount - discount);
        const tax = Math.round(dpp * 0.11 * 100) / 100;
        const total = dpp + tax;

        document.getElementById('purchase-subtotal').textContent = money.format(subtotal);
        document.getElementById('purchase-shipping-value').textContent = money.format(shipping);
        document.getElementById('purchase-discount-value').textContent = money.format(discount);
        document.getElementById('purchase-dpp').textContent = money.format(dpp);
        document.getElementById('purchase-tax').textContent = money.format(tax);
        document.getElementById('purchase-total').textContent = money.format(total);
        warning.hidden = !invalidDiscount;
        submitButton.disabled = invalidDiscount || root.querySelectorAll('.transaction-item-row').length === 0;
    }

    root.addEventListener('input', recalculate);
    root.addEventListener('click', (event) => {
        if (!event.target.matches('.remove-item')) return;
        const rows = root.querySelectorAll('.transaction-item-row');
        if (rows.length <= 1) {
            const row = rows[0];
            row.querySelector('.item-product').selectedIndex = 0;
            row.querySelector('.item-quantity').value = '';
            row.querySelector('.item-price').value = '';
        } else {
            event.target.closest('.transaction-item-row').remove();
            root.querySelectorAll('.transaction-item-row').forEach((row, index) => {
                row.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/items\[\d+\]/, `items[${index}]`);
                });
            });
        }
        recalculate();
    });

    addButton.addEventListener('click', addRow);
    discountInput.addEventListener('input', recalculate);
    shippingInput.addEventListener('input', recalculate);
    addRow();
})();
</script>
@endsection
