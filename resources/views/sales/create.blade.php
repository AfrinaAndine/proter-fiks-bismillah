
@extends('layouts.app', ['title' => 'Input Penjualan'])

@section('content')

<style>
    .sales-create-toolbar {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        width: 100%;
        gap: 20px;
        margin-bottom: 22px;
    }

    .sales-create-toolbar > div {
        flex: 1;
        min-width: 0;
    }

    .sales-create-toolbar > a {
        margin-left: auto !important;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #168b8b !important;
        color: #fff !important;
        border: 1px solid #168b8b !important;
        text-decoration: none;
        white-space: nowrap;
    }

    .sales-create-form {
        width: 100%;
        box-sizing: border-box;
    }

    .sales-create-form .form-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start !important;
        gap: 22px 24px;
    }

    .sales-create-form .form-grid > label {
        display: flex !important;
        flex-direction: column !important;
        align-self: start !important;
        width: 100%;
        min-width: 0;
        gap: 8px;
        margin: 0 !important;
        color: #344054;
    }

    .sales-create-form .form-grid > label.span-2 {
        grid-column: 1 / -1;
    }

    .sales-create-form input,
    .sales-create-form select,
    .sales-create-form textarea {
        width: 100%;
        min-width: 0;
        height: 52px;
        box-sizing: border-box;
        font: inherit;
    }

    .sales-create-form textarea {
        height: auto;
    }

    .sales-create-form label small {
        display: block;
        color: #8490a1;
        font-size: 13px;
        font-weight: 400;
        line-height: 1.5;
        margin: 0;
    }

    .sales-create-form .form-section-heading {
        margin: 30px 0 18px;
        padding-top: 22px;
        border-top: 1px solid #e2e8f0;
    }

    .sales-create-form .form-section-heading h2 {
        margin: 0 0 8px;
    }

    .sales-create-form .form-section-heading p {
        color: #8490a1;
        margin: 0;
    }

    .sales-create-form .transaction-item-row {
        display: grid !important;
        grid-template-columns: minmax(0, 2fr) minmax(130px, .8fr) minmax(180px, 1fr);
        align-items: start;
        gap: 18px 22px;
        padding: 20px;
        margin-bottom: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fbfcfd;
        box-sizing: border-box;
    }

    .sales-create-form .transaction-item-row > label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        margin: 0;
    }

    .sales-create-form .transaction-item-row input,
    .sales-create-form .transaction-item-row select {
        width: 100%;
        height: 52px;
        box-sizing: border-box;
    }

    .sales-create-form .item-row-footer {
        grid-column: 1 / -1;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        border-top: 1px solid #e2e8f0;
        padding-top: 14px;
    }

    .sales-create-form .item-row-footer small {
        color: #8490a1;
        margin: 0;
    }

    .sales-create-form .transaction-summary {
        margin-top: 24px;
    }

    .sales-create-form .transaction-summary small {
        color: #8490a1;
    }

    .sales-create-form .form-actions {
        display: flex;
        justify-content: flex-start;
        margin-top: 22px;
    }

    .sales-create-form .remove-item {
        background: #fff !important;
        color: #168b8b !important;
        border: 1px solid #168b8b !important;
    }

    /* Perbaikan tampilan kolom jatuh tempo */
    #sale-due-date-field[hidden] {
        display: none !important;
    }

    @media (max-width: 768px) {
        .sales-create-toolbar {
            align-items: flex-start !important;
        }

        .sales-create-form .form-grid {
            grid-template-columns: 1fr !important;
        }

        .sales-create-form .form-grid > label.span-2 {
            grid-column: auto;
        }

        .sales-create-form .transaction-item-row {
            grid-template-columns: 1fr;
        }

        .sales-create-form .item-row-footer {
            grid-column: auto;
        }
    }
</style>

<div class="toolbar sales-create-toolbar">
    <div>
        <h1>Input Penjualan</h1>
        <p>Nomor faktur dibuat otomatis setelah transaksi disimpan. Harga jual terisi otomatis dari Master Barang dan tetap dapat diedit. PPN dihitung otomatis sebesar 11% setelah diskon.</p>
    </div>

    <a class="button" href="{{ route('sales.index') }}">Kembali</a>
</div>

<form class="panel form transaction-form sales-create-form"
      method="post"
      action="{{ route('sales.store') }}"
      id="sale-form">

    @csrf

    <div class="form-grid">

        <label>
            Tanggal Penjualan
            <input
                type="date"
                lang="en-GB"
                name="transaction_date"
                id="sale-transaction-date"
                max="{{ now()->toDateString() }}"
                value="{{ old('transaction_date') }}"
                required
            >
            <small>Format tanggal: DD/MM/YYYY.</small>
            @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>
            Pelanggan
            <select name="customer_id" required>
                <option value="">Pilih pelanggan</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') === $customer->id)>
                        {{ $customer->name }} — {{ $customer->id }}
                    </option>
                @endforeach
            </select>
            @error('customer_id')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>
            Jenis Penjualan
            <select name="payment_type" id="sale-payment-type" required>
                <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>Tunai</option>
                <option value="credit" @selected(old('payment_type') === 'credit')>Kredit</option>
            </select>
            @error('payment_type')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label id="sale-due-date-field" hidden>
            Jatuh Tempo
            <input
                type="date"
                lang="en-GB"
                name="due_date"
                id="sale-due-date"
                value="{{ old('due_date') }}"
            >
            <small>Wajib diisi untuk penjualan kredit.</small>
        </label>

        <label>
            Diskon Penjualan (Rp)
            <input
                type="text"
                name="sales_discount"
                id="sales-discount"
                value="{{ old('sales_discount', '0') }}"
                placeholder="Contoh: 1.500.000,50"
                inputmode="decimal"
                autocomplete="off"
            >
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

            <label>
                Barang
                <select name="items[__INDEX__][product_code]" class="item-product" required>
                    <option value="">Pilih barang</option>
                    @foreach($products as $product)
                        <option
                            value="{{ $product->code }}"
                            data-price="{{ number_format((float) $product->unit_price, 2, '.', '') }}"
                            data-stock="{{ number_format((float) $product->stock_quantity, 2, '.', '') }}"
                        >
                            {{ $product->name }} — {{ $product->code }} · stok {{ number_format((float) $product->stock_quantity, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                Jumlah
                <input
                    type="text"
                    name="items[__INDEX__][quantity]"
                    class="item-quantity"
                    inputmode="decimal"
                    placeholder="Jumlah"
                    autocomplete="off"
                    required
                >
            </label>

            <label>
                Harga Jual Satuan (Rp)
                <input
                    type="text"
                    name="items[__INDEX__][unit_price]"
                    class="item-price"
                    inputmode="decimal"
                    placeholder="Contoh: 15.000,50"
                    autocomplete="off"
                    required
                >
            </label>

            <div class="item-row-footer">
                <small class="item-subtotal">Subtotal: Rp 0,00</small>
                <button type="button" class="button button-outline remove-item">Hapus Baris</button>
            </div>

        </div>
    </template>

    <button type="button" class="button secondary" id="add-sale-item">
        Tambah Barang
    </button>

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

    const paymentType = document.getElementById('sale-payment-type');
    const dueDateField = document.getElementById('sale-due-date-field');
    const dueDateInput = document.getElementById('sale-due-date');
    const transactionDateInput = document.getElementById('sale-transaction-date');
    const form = document.getElementById('sale-form');

    const money = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    // Memperbaiki pembacaan format angka Indonesia.
    // 12.000 menjadi 12000
    // 12.000,50 menjadi 12000.50
    // 12000 tetap menjadi 12000
    // -12.000 menjadi -12000
    function parseMoney(value) {
        let text = String(value ?? '')
            .trim()
            .replace(/\s/g, '')
            .replace(/Rp/gi, '');

        if (!text) return 0;

        const isNegative = text.startsWith('-');

        if (isNegative) {
            text = text.substring(1);
        }

        if (!text) return 0;

        if (text.includes(',')) {
            text = text.replace(/\./g, '').replace(',', '.');
        } else if (/^\d{1,3}(\.\d{3})+$/.test(text)) {
            text = text.replace(/\./g, '');
        }

        const number = Number(text);

        if (!Number.isFinite(number)) return 0;

        return isNegative ? -number : number;
    }

    // Memeriksa apakah input merupakan angka yang valid.
    // Angka negatif diperbolehkan untuk dikirim ke validasi Laravel.
    // Input tanda minus saja atau huruf tidak diformat menjadi nol.
    function isValidMoneyInput(value) {
        const text = String(value ?? '')
            .trim()
            .replace(/\s/g, '')
            .replace(/Rp/gi, '');

        if (!text) return true;

        const numberText = text.startsWith('-')
            ? text.substring(1)
            : text;

        if (!numberText) return false;

        return (
            /^\d+$/.test(numberText) ||
            /^\d{1,3}(?:\.\d{3})+$/.test(numberText) ||
            /^\d+(?:,\d{1,2})?$/.test(numberText) ||
            /^\d{1,3}(?:\.\d{3})+,\d{1,2}$/.test(numberText) ||
            /^\d+\.\d{1,2}$/.test(numberText)
        );
    }

    function formatMoney(value) {
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }).format(Number(value || 0));
    }

    function formatInputMoney(input) {
        input.value = formatMoney(parseMoney(input.value));
    }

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
            const quantity = Math.max(
                0,
                Number(row.querySelector('.item-quantity').value || 0)
            );

            const price = Math.max(
                0,
                parseMoney(row.querySelector('.item-price').value)
            );

            const lineTotal = quantity * price;

            subtotal += lineTotal;

            row.querySelector('.item-subtotal').textContent =
                `Subtotal: ${money.format(lineTotal)}`;
        });

        const discount = Math.max(0, parseMoney(discountInput.value));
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

        // Tombol simpan tetap aktif.
        // Validasi jumlah, harga, dan diskon dilakukan oleh Laravel
        // setelah pengguna menekan tombol Simpan.
    }

    root.addEventListener('change', (event) => {
        if (event.target.matches('.item-product')) {
            const option = event.target.selectedOptions[0];
            const row = event.target.closest('.transaction-item-row');

            row.querySelector('.item-price').value = option?.dataset.price
                ? formatMoney(option.dataset.price)
                : '';

            recalculate();
        }
    });

    root.addEventListener('input', recalculate);

    root.addEventListener('focusout', (event) => {
        if (event.target.matches('.item-price')) {
            // Format hanya jika input berupa angka yang valid.
            // Nilai nol dan negatif tetap dipertahankan.
            // Tanda minus saja atau huruf tidak diubah menjadi nol.
            if (isValidMoneyInput(event.target.value)) {
                formatInputMoney(event.target);
            }

            recalculate();
        }
    });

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
                    field.name = field.name.replace(
                        /items\[\d+\]/,
                        `items[${index}]`
                    );
                });
            });
        }

        recalculate();
    });

    addButton.addEventListener('click', addRow);
    discountInput.addEventListener('input', recalculate);

    discountInput.addEventListener('focusout', () => {
        // Format hanya jika input diskon berupa angka yang valid.
        // Jika diisi huruf atau tanda minus saja, biarkan nilainya
        // agar Laravel dapat memvalidasi.
        if (isValidMoneyInput(discountInput.value)) {
            formatInputMoney(discountInput);
        }

        recalculate();
    });

    // Tunai menyembunyikan jatuh tempo.
    // Kredit menampilkan jatuh tempo dan mewajibkan pengisian.
    function toggleDueDate() {
        const isCredit = paymentType.value === 'credit';

        if (isCredit) {
            dueDateField.hidden = false;
            dueDateInput.required = true;
        } else {
            dueDateField.hidden = true;
            dueDateInput.required = false;
            dueDateInput.value = '';
        }
    }

    paymentType.addEventListener('change', toggleDueDate);

    transactionDateInput.addEventListener('change', () => syncDueDateMinimum(true));
    syncDueDateMinimum();

    form.addEventListener('submit', (event) => {
        const transactionDate = transactionDateInput.value;

        if (!transactionDate) {
            event.preventDefault();
            alert('Tanggal penjualan wajib dipilih.');
            transactionDateInput.focus();
            return;
        }

        if (paymentType.value === 'credit') {
            if (!dueDateInput.value) {
                event.preventDefault();
                alert('Tanggal jatuh tempo wajib dipilih untuk penjualan kredit.');
                dueDateInput.focus();
                return;
            }

            if (dueDateInput.value <= transactionDate) {
                event.preventDefault();
                alert('Tanggal jatuh tempo harus setelah tanggal penjualan.');
                dueDateInput.focus();
                return;
            }
        }

        // Jika diskon valid, ubah ke angka standar untuk Laravel.
        // Jika diskon tidak valid, biarkan nilainya agar divalidasi Laravel.
        if (isValidMoneyInput(discountInput.value)) {
            discountInput.value = parseMoney(discountInput.value).toFixed(2);
        }

        // Normalisasi harga hanya jika inputnya angka yang valid.
        // Angka nol dan negatif tetap dikirim ke Laravel.
        // Tanda minus saja atau huruf tidak diubah menjadi nol.
        root.querySelectorAll('.transaction-item-row').forEach((row) => {
            const priceInput = row.querySelector('.item-price');

            if (isValidMoneyInput(priceInput.value)) {
                priceInput.value = parseMoney(priceInput.value).toFixed(2);
            }
        });

        // Jumlah tidak diubah oleh JavaScript.
        // Laravel akan memvalidasi jumlah dan harga setelah form dikirim.
    });

    // Atur tampilan awal sesuai jenis penjualan.
    toggleDueDate();
    addRow();
})();
</script>

@endsection
