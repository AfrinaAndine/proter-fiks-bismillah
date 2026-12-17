@extends('layouts.app', ['title' => 'Input Pembelian'])

@section('content')

<style>
    /* Input angka tanpa spinner */
    #purchase-form input.no-spinner::-webkit-inner-spin-button,
    #purchase-form input.no-spinner::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    #purchase-form input.no-spinner {
        -moz-appearance: textfield;
        appearance: textfield;
    }

    /* Form utama dua kolom */
    #purchase-form .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 24px;
        align-items: start;
    }

    /* Samakan susunan label dan input di setiap kolom */
    #purchase-form .form-grid > label {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
        margin: 0;
    }

    #purchase-form .form-grid > label input,
    #purchase-form .form-grid > label select {
        width: 100%;
        box-sizing: border-box;
        margin: 0 !important;
    }

    #purchase-form .form-grid > label small {
        margin-top: -4px;
    }

    #purchase-form .form-grid .span-2 {
        grid-column: 1 / -1;
    }

    @media (max-width: 768px) {
        #purchase-form .form-grid {
            grid-template-columns: 1fr;
        }

        #purchase-form .form-grid .span-2 {
            grid-column: auto;
        }
    }
</style>

<div class="toolbar">
    <div>
        <h1>Input Pembelian</h1>

        <p>
            PPN dihitung per barang menggunakan tarif masing-masing baris setelah alokasi diskon dan biaya angkut secara proporsional.
        </p>
    </div>

    <a class="button" href="{{ route('purchases.index') }}">
        Kembali
    </a>
</div>

<form
    class="panel form transaction-form"
    method="post"
    enctype="multipart/form-data"
    action="{{ route('purchases.store') }}"
    id="purchase-form"
>
    @csrf

    <div class="form-grid">

        <label>Tanggal Pembelian
            <input
                type="date"
                lang="id"
                name="transaction_date"
                value="{{ old('transaction_date', now()->toDateString()) }}"
                max="{{ now()->toDateString() }}"
                required
            >
        </label>

        <label>Supplier
            <select name="supplier_code" required>
                <option value="">Pilih supplier</option>

                @foreach($suppliers as $supplier)
                    <option
                        value="{{ $supplier->supplier_code }}"
                        @selected(old('supplier_code') === $supplier->supplier_code)
                    >
                        {{ $supplier->name }} — {{ $supplier->supplier_code }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>Jenis Pembelian
            <select name="payment_type" required>
                <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>
                    Tunai
                </option>

                <option value="credit" @selected(old('payment_type') === 'credit')>
                    Kredit
                </option>
            </select>
        </label>

        <label>Jatuh Tempo
            <span
                id="due-date-required-mark"
                style="color: #dc2626;"
                @if (old('payment_type', 'cash') !== 'credit') hidden @endif
            >*</span>

            <input
                type="date"
                lang="id"
                name="due_date"
                id="purchase-due-date"
                value="{{ old('due_date') }}"
                @required(old('payment_type') === 'credit')
            >

            <small id="due-date-hint">
                {{ old('payment_type') === 'credit'
                    ? 'Wajib diisi karena pembelian kredit.'
                    : 'Opsional untuk pembelian tunai.' }}
            </small>

            @error('due_date')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>Biaya Angkut (Rp)
            <input
                type="text"
                inputmode="decimal"
                name="shipping_cost"
                id="shipping-cost"
                class="money-input"
                value="{{ old('shipping_cost', '0') }}"
                autocomplete="off"
            >
        </label>

        <label>Diskon Pembelian (Rp)
            <input
                type="text"
                inputmode="decimal"
                name="purchase_discount"
                id="purchase-discount"
                class="money-input"
                value="{{ old('purchase_discount', '0') }}"
                autocomplete="off"
            >

            <small>
                Diskon nominal seluruh faktur, dialokasikan proporsional ke semua barang.
            </small>

            @error('purchase_discount')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label class="span-2">
            Upload Dokumen Struk / Faktur Pemasok <span style="color: #dc2626;">*</span>

            <input
                type="file"
                id="receipt-file"
                name="receipt_file"
                accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                required
            >

            <small>
                Wajib diisi. Format PDF, JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 5 MB.
            </small>

            @error('receipt_file')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

    </div>

    <div class="ocr-panel">

        <div class="ocr-panel-head">
            <div>
                <strong>Pemindaian Bukti dengan OCR AI</strong>

                <p class="field-hint">
                    Pilih dokumen pada kolom upload di atas, lalu klik Scan.
                    Supplier, tanggal, jatuh tempo, tipe bayar, ongkir, diskon,
                    baris barang, dan tarif PPN tiap barang akan diisi otomatis.
                    File yang sudah dipilih tetap tersimpan saat Anda menekan Simpan.
                </p>
            </div>

            <button type="button" class="button button-outline" id="ocr-scan-button">
                Scan Bukti dengan OCR AI
            </button>
        </div>

        <p class="ocr-status" id="ocr-status" role="status" hidden></p>

        <ul class="ocr-detail-list" id="ocr-detail-list" hidden></ul>

        <div class="tax-warning" id="tax-conflict-warning" role="alert" hidden></div>

    </div>

    <div class="form-section-heading">
        <h2>Detail Barang</h2>

        <p>
            Masukkan kuantitas, harga beli, dan pengaturan pajak per barang sesuai faktur pemasok.
            Pajak mengikuti master barang; pilih tarif khusus untuk mengubah persentase per baris.
        </p>
    </div>

    <div id="purchase-items" class="repeat-rows"></div>

    <template id="purchase-item-template">

        <div class="repeat-row transaction-item-row">

            <label>Barang
                <select name="items[__INDEX__][product_code]" class="item-product" required>
                    <option value="">Pilih barang</option>

                    @foreach($products as $product)
                        <option
                            value="{{ $product->code }}"
                            data-unit="{{ $product->unit }}"
                            data-tax-id="{{ $product->tax_id }}"
                            data-tax-rate="{{ $product->tax_rate }}"
                        >
                            {{ $product->name }} — {{ $product->code }} ·
                            {{ $product->tax?->name ?? ((float) $product->tax_rate > 0 ? 'PPN '.number_format((float) $product->tax_rate, 2, ',', '.').'%' : 'Non-PPN') }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>Jumlah
                <input
                    type="number"
                    name="items[__INDEX__][quantity]"
                    class="item-quantity no-spinner"
                    min="1"
                    step="1"
                    inputmode="numeric"
                    required
                >
            </label>

            <label>Harga Beli Satuan (Rp)
                <input
                    type="text"
                    inputmode="decimal"
                    name="items[__INDEX__][unit_price]"
                    class="item-price money-input"
                    autocomplete="off"
                    required
                >
            </label>

            <div class="item-row-footer">

                <label class="item-tax-toggle">

                    <select name="items[__INDEX__][tax_id]" class="item-tax-id" aria-label="Pajak barang">

                        <option value="">Non-PPN / Tanpa Pajak</option>

                        @foreach($taxes as $tax)
                            <option value="{{ $tax->id }}" data-rate="{{ $tax->rate }}">
                                {{ $tax->name }}
                                ({{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%)
                            </option>
                        @endforeach

                        <option value="__custom__">Tarif Khusus (Input Manual)</option>

                    </select>

                    <input
                        type="number"
                        name="items[__INDEX__][tax_rate]"
                        class="item-tax-rate no-spinner"
                        min="0"
                        max="100"
                        step="0.01"
                        inputmode="decimal"
                        value="0"
                        required
                    >

                    <span class="item-tax-label">PPN (%)</span>

                </label>

                <small class="item-subtotal">Subtotal: Rp 0,00</small>

                <button type="button" class="button button-outline remove-item">
                    Hapus Baris
                </button>

            </div>

        </div>

    </template>

    <button type="button" class="button secondary" id="add-purchase-item">
        Tambah Barang
    </button>

    <div class="transaction-summary">

        <div>
            <span>Subtotal Barang</span>
            <strong id="purchase-subtotal">Rp 0,00</strong>
        </div>

        <div>
            <span>Diskon Faktur</span>
            <strong id="purchase-discount-value">Rp 0,00</strong>
        </div>

        <div>
            <span>Biaya Angkut</span>
            <strong id="purchase-shipping-value">Rp 0,00</strong>
        </div>

        <div>
            <span>DPP Kena PPN</span>
            <strong id="purchase-dpp-taxable">Rp 0,00</strong>
        </div>

        <div>
            <span>DPP Non-PPN</span>
            <strong id="purchase-dpp-non-taxable">Rp 0,00</strong>
        </div>

        <div>
            <span>Total PPN</span>
            <strong id="purchase-tax">Rp 0,00</strong>
        </div>

        <div class="transaction-grand-total">
            <span>Total Akhir</span>
            <strong id="purchase-total">Rp 0,00</strong>
        </div>

        <small>
            DPP tiap baris adalah nilai bersih setelah diskon dan biaya angkut dialokasikan proporsional.
            Total PPN adalah akumulasi DPP baris dikalikan tarif PPN baris.
            Total Akhir = Subtotal Barang − Diskon + Biaya Angkut + Total PPN.
            Nilai final dihitung ulang oleh server.
        </small>

        <p class="error" id="purchase-discount-warning" hidden>
            Diskon tidak boleh melebihi subtotal barang ditambah biaya angkut.
        </p>

    </div>

    <div class="form-actions">
        <button type="submit" id="submit-purchase">
            Simpan Pengajuan Pembelian
        </button>
    </div>

</form>

<script>
(() => {

    const form = document.getElementById('purchase-form');

    const root = document.getElementById('purchase-items');
    const template = document.getElementById('purchase-item-template');
    const addButton = document.getElementById('add-purchase-item');

    const discountInput = document.getElementById('purchase-discount');
    const shippingInput = document.getElementById('shipping-cost');

    const dueDateInput = document.getElementById('purchase-due-date');
    const warning = document.getElementById('purchase-discount-warning');
    const submitButton = document.getElementById('submit-purchase');

    const money = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    /*
    |--------------------------------------------------------------------------
    | FORMAT ANGKA RUPIAH
    |--------------------------------------------------------------------------
    | Contoh:
    | 1000000       menjadi 1.000.000
    | 1000000,50    menjadi 1.000.000,50
    */

    function parseMoney(value) {
        let text = String(value ?? '').trim();

        if (!text) return 0;

        text = text.replace(/\s/g, '');
        text = text.replace(/\./g, '');
        text = text.replace(',', '.');

        const result = Number(text);

        return Number.isFinite(result) ? result : 0;
    }

    function formatMoneyInput(value) {
        let text = String(value ?? '').replace(/[^\d,]/g, '');

        const parts = text.split(',');
        let integerPart = parts[0] || '';
        const decimalPart = parts.length > 1 ? parts.slice(1).join('').slice(0, 2) : null;

        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        if (decimalPart !== null) {
            return integerPart + ',' + decimalPart;
        }

        return integerPart;
    }

    function getMoneyValue(input) {
        return parseMoney(input.value);
    }

    function normalizeMoneyFields() {
        form.querySelectorAll('.money-input').forEach((input) => {
            input.value = String(getMoneyValue(input));
        });
    }

    function restoreMoneyFormatting() {
        form.querySelectorAll('.money-input').forEach((input) => {
            input.value = formatMoneyInput(input.value);
        });
    }

    function initializeMoneyInputs() {
        form.querySelectorAll('.money-input').forEach((input) => {
            const value = input.value;

            // Nilai awal dari database/server menggunakan format desimal standar.
            if (value && !value.includes(',')) {
                const numeric = Number(value);

                if (Number.isFinite(numeric)) {
                    input.value = new Intl.NumberFormat('id-ID', {
                        useGrouping: true,
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    }).format(numeric);
                }
            } else {
                input.value = formatMoneyInput(value);
            }
        });
    }

    form.addEventListener('input', (event) => {
        if (!event.target.matches('.money-input')) return;

        const input = event.target;
        const oldPosition = input.selectionStart ?? input.value.length;

        input.value = formatMoneyInput(input.value);

        const newPosition = Math.min(input.value.length, oldPosition);

        input.setSelectionRange(newPosition, newPosition);

        recalculate();
    });

    form.addEventListener('focusout', (event) => {
        if (!event.target.matches('.money-input')) return;

        const input = event.target;

        if (input.value === '') {
            input.value = '0';
        }

        input.value = formatMoneyInput(input.value);

        recalculate();
    });

    const ocrButton = document.getElementById('ocr-scan-button');
    const ocrStatus = document.getElementById('ocr-status');
    const ocrDetail = document.getElementById('ocr-detail-list');
    const taxWarning = document.getElementById('tax-conflict-warning');
    const receiptInput = document.getElementById('receipt-file');

    const ocrEndpoint = @json(route('ocr.scan'));
    const csrfToken = @json(csrf_token());

    const supplierSelect = document.querySelector('select[name="supplier_code"]');
    const paymentTypeSelect = document.querySelector('select[name="payment_type"]');
    const transactionDateInput = document.querySelector('input[name="transaction_date"]');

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

    transactionDateInput.addEventListener('change', () => syncDueDateMinimum(true));
    syncDueDateMinimum(true);

    const dueDateRequiredMark = document.getElementById('due-date-required-mark');
    const dueDateHint = document.getElementById('due-date-hint');

    // Jatuh tempo wajib saat Kredit, opsional saat Tunai.
    function syncDueDateRequirement() {
        const isCredit = paymentTypeSelect.value === 'credit';
        dueDateInput.required = isCredit;
        dueDateRequiredMark.hidden = !isCredit;
        dueDateHint.textContent = isCredit
            ? 'Wajib diisi karena pembelian kredit.'
            : 'Opsional untuk pembelian tunai.';
    }

    paymentTypeSelect.addEventListener('change', syncDueDateRequirement);
    syncDueDateRequirement();

    const round2 = (value) => Math.round(value * 100) / 100;

    const normalizeRate = (value) => Math.max(0, Math.min(100, Number(value || 0)));

    function addRow() {
        const index = root.querySelectorAll('.transaction-item-row').length;

        const fragment = template.content.cloneNode(true);

        fragment.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replaceAll('__INDEX__', String(index));
        });

        root.appendChild(fragment);

        syncTaxLabels();
        recalculate();
    }

    function setLineTax(row, taxId, rate, forceCustom = false) {
        const select = row.querySelector('.item-tax-id');
        const input = row.querySelector('.item-tax-rate');

        const availableTax =
            taxId !== null &&
            taxId !== undefined &&
            taxId !== '' &&
            [...select.options].some((option) => option.value === String(taxId));

        const missingTax = taxId !== null && taxId !== undefined && taxId !== '';

        select.value = availableTax ? String(taxId) : (missingTax || forceCustom ? '__custom__' : '');

        select.disabled = forceCustom || missingTax || select.value === '__custom__';

        input.value = rate ?? (availableTax ? select.selectedOptions[0]?.dataset.rate : 0) ?? 0;

        syncTaxLabels();
    }

    function syncTaxLabels() {
        root.querySelectorAll('.transaction-item-row').forEach((row) => {
            const rate = normalizeRate(row.querySelector('.item-tax-rate').value);
            const label = row.querySelector('.item-tax-label');

            label.textContent = `PPN (${rate}%)`;
        });
    }

    function recalculate() {
        const rows = [...root.querySelectorAll('.transaction-item-row')];

        let subtotal = 0;

        const lineData = rows.map((row) => {
            const quantity = Math.max(0, Number(row.querySelector('.item-quantity').value || 0));
            const price = getMoneyValue(row.querySelector('.item-price'));
            const rate = normalizeRate(row.querySelector('.item-tax-rate').value);

            const lineSubtotal = round2(quantity * price);

            subtotal += lineSubtotal;

            return {
                row,
                quantity,
                price,
                rate,
                lineSubtotal
            };
        });

        subtotal = round2(subtotal);

        const discount = Math.max(0, getMoneyValue(discountInput));
        const shipping = Math.max(0, getMoneyValue(shippingInput));

        const totalBeforeTax = round2(subtotal - discount + shipping);

        const discountWarning = discount > subtotal + shipping;

        warning.hidden = !discountWarning;
        submitButton.disabled = discountWarning;

        const allocationBase = subtotal > 0 ? subtotal : 0;

        let taxableDpp = 0;
        let nonTaxableDpp = 0;
        let totalTax = 0;

        lineData.forEach((line) => {
            const share = allocationBase > 0
                ? line.lineSubtotal / allocationBase
                : 0;

            const allocatedDiscount = round2(discount * share);
            const allocatedShipping = round2(shipping * share);

            const dpp = round2(
                line.lineSubtotal - allocatedDiscount + allocatedShipping
            );

            const tax = round2(dpp * line.rate / 100);

            if (line.rate > 0) {
                taxableDpp += dpp;
            } else {
                nonTaxableDpp += dpp;
            }

            totalTax += tax;

            line.row.querySelector('.item-subtotal').textContent =
                `Subtotal: ${money.format(line.lineSubtotal)}`;
        });

        taxableDpp = round2(taxableDpp);
        nonTaxableDpp = round2(nonTaxableDpp);
        totalTax = round2(totalTax);

        const grandTotal = round2(totalBeforeTax + totalTax);

        document.getElementById('purchase-subtotal').textContent = money.format(subtotal);
        document.getElementById('purchase-discount-value').textContent = money.format(discount);
        document.getElementById('purchase-shipping-value').textContent = money.format(shipping);
        document.getElementById('purchase-dpp-taxable').textContent = money.format(taxableDpp);
        document.getElementById('purchase-dpp-non-taxable').textContent = money.format(nonTaxableDpp);
        document.getElementById('purchase-tax').textContent = money.format(totalTax);
        document.getElementById('purchase-total').textContent = money.format(grandTotal);

        return {
            subtotal,
            discount,
            shipping,
            taxableDpp,
            nonTaxableDpp,
            totalTax,
            grandTotal
        };
    }

    root.addEventListener('change', (event) => {
        const row = event.target.closest('.transaction-item-row');

        if (!row) return;

        if (event.target.matches('.item-product')) {
            const selected = event.target.selectedOptions[0];

            if (selected) {
                const taxId = selected.dataset.taxId ?? '';
                const taxRate = selected.dataset.taxRate ?? 0;

                setLineTax(row, taxId, taxRate);
            }
        }

        if (event.target.matches('.item-tax-id')) {
            const select = event.target;
            const selected = select.selectedOptions[0];
            const rateInput = row.querySelector('.item-tax-rate');

            if (select.value === '__custom__') {
                select.disabled = true;
                rateInput.disabled = false;
                rateInput.focus();
            } else {
                select.disabled = false;
                rateInput.disabled = false;
                rateInput.value = selected?.dataset.rate ?? 0;
            }

            syncTaxLabels();
        }

        recalculate();
    });

    root.addEventListener('input', (event) => {
        if (
            event.target.matches('.item-quantity') ||
            event.target.matches('.item-price') ||
            event.target.matches('.item-tax-rate')
        ) {
            syncTaxLabels();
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

            setLineTax(row, '', 0);

            syncTaxLabels();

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

    function setOcrStatus(message, state) {
        ocrStatus.textContent = message || '';

        ocrStatus.hidden = !message;

        ocrStatus.className = 'ocr-status' + (state ? ` is-${state}` : '');
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char]));
    }

    function renderOcrDetails(result) {
        const data = result.data || {};

        const lines = [];

        if (data.supplier_name) {
            lines.push(
                result.supplier
                    ? `Supplier terdeteksi: ${data.supplier_name} → cocok dengan ${result.supplier.supplier_name} (${result.supplier.supplier_code})`
                    : `Supplier terdeteksi: ${data.supplier_name} → belum cocok dengan master supplier`
            );
        }

        if (data.invoice_number) {
            lines.push(`Nomor faktur: ${data.invoice_number}`);
        }

        if (data.due_date) {
            lines.push(`Jatuh tempo: ${data.due_date}`);
        }

        if (data.tax_mode) {
            const rate =
                data.tax_rate !== null && data.tax_rate !== undefined
                    ? ` ${data.tax_rate}%`
                    : '';

            lines.push(`Mode pajak pada dokumen: ${data.tax_mode}${rate}`);
        }

        if (Array.isArray(result.items) && result.items.length > 0) {
            const summary = result.summary || {};

            lines.push(
                `Barang: ${summary.items_matched} cocok, ${summary.items_unmatched} perlu dipilih manual.`
            );

            lines.push(
                `${summary.items_taxable} barang kena PPN, ${summary.items_non_taxable} barang Non-PPN sesuai tarif master/dokumen.`
            );
        }

        ocrDetail.innerHTML = lines.map((line) => `<li>${escapeHtml(line)}</li>`).join('');

        ocrDetail.hidden = lines.length === 0;
    }

    function renderTaxConflicts(result) {
        const conflicts = (result.items || []).filter((item) => item.tax_conflict);

        if (conflicts.length === 0) {
            taxWarning.hidden = true;
            taxWarning.innerHTML = '';

            return;
        }

        taxWarning.innerHTML = `
            <strong>
                Tarif PPN pada dokumen berbeda dari master data. Periksa PPN (%) tiap barang sebelum menyimpan:
            </strong>
            <ul>
                ${
                    conflicts.map((item) => {
                        const documentRate = item.document_tax_rate ?? 'tidak terbaca';

                        const masterRate = item.master_tax_rate ?? item.tax_rate ?? 0;

                        return `
                            <li>
                                ${escapeHtml(item.product_name || item.product_code)}
                                — dokumen: ${escapeHtml(documentRate)}%;
                                master ${escapeHtml(item.system_product_name || '')}:
                                ${escapeHtml(masterRate)}%.
                                Baris diisi mengikuti master (${escapeHtml(masterRate)}%).
                            </li>
                        `;
                    }).join('')
                }
            </ul>
        `;

        taxWarning.hidden = false;
    }

    function applyOcrResult(result) {
        const data = result.data || {};

        if (data.transaction_date) {
            transactionDateInput.value = data.transaction_date;
        }

        if (data.due_date) {
            dueDateInput.value = data.due_date;
        }

        syncDueDateMinimum(true);

        if (data.payment_type) {
            paymentTypeSelect.value = data.payment_type;
            syncDueDateRequirement();
        }

        if (result.supplier?.supplier_code) {
            supplierSelect.value = result.supplier.supplier_code;
        }

        if (data.shipping_cost !== null && data.shipping_cost !== undefined) {
            shippingInput.value = formatMoneyInput(
                String(data.shipping_cost).replace('.', ',')
            );
        }

        if (data.purchase_discount !== null && data.purchase_discount !== undefined) {
            discountInput.value = formatMoneyInput(
                String(data.purchase_discount).replace('.', ',')
            );
        }

        const items = Array.isArray(result.items)
            ? result.items.filter((item) => item.product_name || item.product_code)
            : [];

        if (items.length > 0) {
            root.innerHTML = '';

            items.forEach((item) => {
                addRow();

                const row = root.lastElementChild;

                const select = row.querySelector('.item-product');

                if (item.product_code) {
                    select.value = item.product_code;
                }

                setLineTax(
                    row,
                    item.tax_id ?? (item.matched ? select.selectedOptions[0]?.dataset.taxId : null),
                    item.tax_rate ?? 0,
                    !item.matched
                );

                if (item.quantity !== null && item.quantity !== undefined) {
                    row.querySelector('.item-quantity').value = item.quantity;
                }

                if (item.unit_price !== null && item.unit_price !== undefined) {
                    row.querySelector('.item-price').value = formatMoneyInput(
                        String(item.unit_price).replace('.', ',')
                    );
                }

                const hint = document.createElement('small');

                hint.className = 'error';

                hint.textContent = select.value
                    ? `Barang OCR: ${item.product_name || item.product_code} — dipetakan ke master ${select.options[select.selectedIndex]?.textContent?.trim() || ''}`
                    : `Barang "${item.product_name || 'tanpa nama'}" belum cocok dengan master barang. Pilih barang yang sesuai.`;

                row.querySelector('.item-row-footer').prepend(hint);
            });
        }

        syncTaxLabels();

        recalculate();
    }

    ocrButton.addEventListener('click', async () => {
        const file = receiptInput.files && receiptInput.files[0];

        if (!file) {
            setOcrStatus(
                'Pilih file bukti transaksi pada kolom upload terlebih dahulu.',
                'error'
            );

            return;
        }

        const formData = new FormData();

        formData.append('file', file);
        formData.append('document_type', 'purchase');

        ocrButton.disabled = true;

        setOcrStatus('Memindai dokumen dengan OCR AI... Mohon tunggu.', 'loading');

        ocrDetail.hidden = true;
        taxWarning.hidden = true;

        try {
            const response = await fetch(ocrEndpoint, {
                method: 'POST',

                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },

                body: formData,
            });

            const payload = await response.json().catch(() => null);

            if (!response.ok || !payload || !payload.success) {
                const fallback = response.status === 419
                    ? 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.'
                    : 'Pemindaian dokumen gagal. Silakan coba lagi.';

                throw new Error(payload?.message || fallback);
            }

            applyOcrResult(payload.result || {});

            renderOcrDetails(payload.result || {});

            renderTaxConflicts(payload.result || {});

            setOcrStatus(
                'Hasil OCR berhasil diterapkan. Periksa kembali data sebelum menyimpan.',
                'success'
            );

        } catch (error) {
            setOcrStatus(
                error.message || 'Pemindaian dokumen gagal. Silakan coba lagi.',
                'error'
            );

        } finally {
            ocrButton.disabled = false;
        }
    });

    /*
    |--------------------------------------------------------------------------
    | PERSIAPAN SEBELUM SUBMIT
    |--------------------------------------------------------------------------
    | Ubah angka Indonesia menjadi angka standar agar Laravel menerima
    | nilai numerik yang benar.
    */

    form.addEventListener('submit', () => {
        normalizeMoneyFields();
    });

    initializeMoneyInputs();

    addRow();

})();
</script>

@endsection