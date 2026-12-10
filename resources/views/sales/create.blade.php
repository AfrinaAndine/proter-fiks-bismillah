@extends('layouts.app', ['title' => 'Input Penjualan'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Penjualan</h1>
        <p>Nomor faktur dibuat otomatis setelah transaksi disimpan. Harga jual terisi otomatis dari Master Barang dan tetap dapat diedit. PPN dihitung otomatis sebesar 11% setelah diskon.</p>
    </div>
    <a class="button button-outline" href="{{ route('sales.index') }}">Kembali</a>
</div>

<form class="panel form transaction-form" method="post" action="{{ route('sales.store') }}" id="sale-form">
    @csrf

    <div class="form-grid">
        <label>Tanggal Penjualan
            <input type="date" lang="id" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        </label>

        <label class="span-2">Pelanggan
            <select name="customer_id" required>
                <option value="">Pilih pelanggan</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') === $customer->id)>
                        {{ $customer->name }} — {{ $customer->id }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>Jenis Penjualan
            <select name="payment_type" id="sale-payment-type" required>
                <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>Tunai</option>
                <option value="credit" @selected(old('payment_type') === 'credit')>Kredit</option>
            </select>
        </label>

        <label id="sale-due-date-field" hidden>Jatuh Tempo
            <input type="date" lang="id" name="due_date" id="sale-due-date" value="{{ old('due_date') }}" min="{{ old('transaction_date', now()->toDateString()) }}">
            <small>Wajib diisi untuk penjualan kredit.</small>
        </label>

        <label>Diskon Penjualan (Rp)
            <input type="number" name="sales_discount" id="sales-discount" min="0" step="0.01" value="{{ old('sales_discount', 0) }}">
            <small>Diskon nominal untuk seluruh transaksi.</small>
        </label>
    </div>

    <div class="form-section-heading">
        <h2>Detail Barang</h2>
        <p>Pilih barang untuk mengisi harga jual dari Master Barang. Harga dapat diubah sebelum transaksi diajukan.</p>
    </div>

    <div id="sale-items" class="repeat-rows"></div>

    <template id="sale-item-template">
        <div class="repeat-row transaction-item-row">
            <label>Barang
                <select name="items[__INDEX__][product_code]" class="item-product" required>
                    <option value="">Pilih barang</option>
                    @foreach($products as $product)
                        <option
                            value="{{ $product->code }}"
                            data-price="{{ number_format((float) $product->unit_price, 2, '.', '') }}"
                            data-stock="{{ number_format((float) $product->stock_quantity, 2, '.', '') }}"
                            data-unit="{{ $product->unit }}"
                        >
                            {{ $product->name }} — {{ $product->code }} · stok {{ number_format((float) $product->stock_quantity, 2, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Jumlah
                <input type="number" name="items[__INDEX__][quantity]" class="item-quantity" min="0.01" step="0.01" required>
            </label>
            <label>Harga Jual Satuan (Rp)
                <input type="number" name="items[__INDEX__][unit_price]" class="item-price" min="0.01" step="0.01" required>
            </label>
            <div class="item-row-footer">
                <small class="item-subtotal">Subtotal: Rp 0,00</small>
                <button type="button" class="button button-outline remove-item">Hapus Baris</button>
            </div>
        </div>
    </template>

    <button type="button" class="button secondary" id="add-sale-item">Tambah Barang</button>

    <div class="transaction-summary">
        <div><span>Subtotal Barang</span><strong id="sale-subtotal">Rp 0,00</strong></div>
        <div><span>Diskon</span><strong id="sale-discount-value">Rp 0,00</strong></div>
        <div><span>Dasar Pengenaan Pajak (DPP)</span><strong id="sale-dpp">Rp 0,00</strong></div>
        <div><span>PPN 11% (otomatis)</span><strong id="sale-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Penjualan</span><strong id="sale-total">Rp 0,00</strong></div>
        <small>Perhitungan menggunakan skema PPN ditambahkan di luar harga (exclusive). Total akhir dihitung ulang oleh server.</small>
        <p class="error" id="sale-discount-warning" hidden>Diskon tidak boleh melebihi subtotal barang.</p>
    </div>

    <div class="form-actions">
        <button type="submit" id="submit-sale">Simpan Pengajuan Penjualan</button>
    </div>
</form>

<script>
(() => {
    const root = document.getElementById('sale-items');
    const template = document.getElementById('sale-item-template');
    const addButton = document.getElementById('add-sale-item');
    const discountInput = document.getElementById('sales-discount');
    const warning = document.getElementById('sale-discount-warning');
    const submitButton = document.getElementById('submit-sale');
    const paymentType = document.getElementById('sale-payment-type');
    const dueDateField = document.getElementById('sale-due-date-field');
    const dueDateInput = document.getElementById('sale-due-date');
    const transactionDateInput = document.querySelector('input[name="transaction_date"]');
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function nextDate(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return '';
        const [year, month, day] = value.split('-').map(Number);
        return new Date(Date.UTC(year, month - 1, day + 1)).toISOString().slice(0, 10);
    }

    function syncDueDateMinimum(clearInvalidDueDate = false) {
        const minimum = nextDate(transactionDateInput.value);
        if (!minimum) {
            dueDateInput.removeAttribute('min');
            return;
        }

        dueDateInput.min = minimum;
        if (clearInvalidDueDate && dueDateInput.value && dueDateInput.value < minimum) {
            dueDateInput.value = '';
        }
    }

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

        const discount = Math.max(0, Number(discountInput.value || 0));
        const invalidDiscount = discount > subtotal + 0.00001;
        const dpp = Math.max(0, subtotal - discount);
        const tax = Math.round(dpp * 0.11 * 100) / 100;
        const total = dpp + tax;

        document.getElementById('sale-subtotal').textContent = money.format(subtotal);
        document.getElementById('sale-discount-value').textContent = money.format(discount);
        document.getElementById('sale-dpp').textContent = money.format(dpp);
        document.getElementById('sale-tax').textContent = money.format(tax);
        document.getElementById('sale-total').textContent = money.format(total);
        warning.hidden = !invalidDiscount;
        submitButton.disabled = invalidDiscount || root.querySelectorAll('.transaction-item-row').length === 0;
    }

    root.addEventListener('change', (event) => {
        if (event.target.matches('.item-product')) {
            const option = event.target.selectedOptions[0];
            const row = event.target.closest('.transaction-item-row');
            row.querySelector('.item-price').value = option?.dataset.price ?? '';
            const quantity = row.querySelector('.item-quantity');
            if (option?.dataset.stock) quantity.max = option.dataset.stock;
            else quantity.removeAttribute('max');
        }
        recalculate();
    });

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

    function toggleDueDate() {
        const isCredit = paymentType.value === 'credit';
        dueDateField.hidden = !isCredit;
        dueDateInput.required = isCredit;
        if (!isCredit) dueDateInput.value = '';
    }
    paymentType.addEventListener('change', toggleDueDate);
    transactionDateInput.addEventListener('change', () => syncDueDateMinimum(true));
    syncDueDateMinimum();
    toggleDueDate();
    addRow();
})();
</script>
@endsection
