@extends('layouts.app', ['title' => 'Input Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Pembelian</h1>
        <p>PPN dihitung otomatis setelah diskon sesuai mode dan tarif yang dipilih (default 11%). Diskon dan biaya angkut dapat diisi sesuai dokumen pembelian.</p>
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
        <label>Jatuh Tempo
            <input type="date" name="due_date" id="purchase-due-date" value="{{ old('due_date') }}">
            <small>Opsional, biasanya diisi untuk pembelian kredit.</small>
        </label>
        <label>Biaya Angkut (Rp)
            <input type="number" name="shipping_cost" id="shipping-cost" min="0" step="0.01" value="{{ old('shipping_cost', 0) }}">
        </label>
        <label>Mode Pajak
            <select name="tax_mode" id="purchase-tax-mode">
                <option value="exclusive" @selected(old('tax_mode', 'exclusive') === 'exclusive')>Exclusive (PPN ditambahkan)</option>
                <option value="inclusive" @selected(old('tax_mode') === 'inclusive')>Inclusive (harga termasuk PPN)</option>
                <option value="non_tax" @selected(old('tax_mode') === 'non_tax')>Non-tax (tanpa PPN)</option>
            </select>
        </label>
        <label>Tarif PPN (%)
            <input type="number" name="tax_rate" id="purchase-tax-rate" min="0" max="100" step="0.01" value="{{ old('tax_rate', 11) }}">
        </label>
        <label class="span-2">Diskon Pembelian (Rp)
            <input type="number" name="purchase_discount" id="purchase-discount" min="0" step="0.01" value="{{ old('purchase_discount', 0) }}">
            <small>Diskon nominal untuk seluruh transaksi pembelian.</small>
            @error('purchase_discount')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label class="span-2">Upload Dokumen Struk / Faktur Pemasok
            <input type="file" id="receipt-file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
            <small>Opsional. Format PDF, JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 10 MB.</small>
            @error('receipt_file')<small class="error">{{ $message }}</small>@enderror
        </label>
    </div>

    <div class="ocr-panel">
        <div class="ocr-panel-head">
            <div>
                <strong>Pemindaian Bukti dengan OCR AI</strong>
                <p class="field-hint">Pilih dokumen pada kolom upload di atas, lalu klik Scan. Supplier, tanggal, jatuh tempo, tipe bayar, mode dan tarif pajak, ongkir, diskon, dan baris barang akan diisi otomatis. File yang sudah dipilih tetap tersimpan saat Anda menekan Simpan.</p>
            </div>
            <button type="button" class="button button-outline" id="ocr-scan-button">Scan Bukti dengan OCR AI</button>
        </div>
        <p class="ocr-status" id="ocr-status" role="status" hidden></p>
        <ul class="ocr-detail-list" id="ocr-detail-list" hidden></ul>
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
        <div><span>PPN otomatis</span><strong id="purchase-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Pembelian</span><strong id="purchase-total">Rp 0,00</strong></div>
        <small>Perhitungan sementara menganggap biaya angkut masuk ke dasar pengenaan PPN. Total akhir dihitung ulang oleh server berdasarkan mode dan tarif pajak di atas.</small>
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
    const dueDateInput = document.getElementById('purchase-due-date');
    const taxModeSelect = document.getElementById('purchase-tax-mode');
    const taxRateInput = document.getElementById('purchase-tax-rate');
    const warning = document.getElementById('purchase-discount-warning');
    const submitButton = document.getElementById('submit-purchase');
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const ocrButton = document.getElementById('ocr-scan-button');
    const ocrStatus = document.getElementById('ocr-status');
    const ocrDetail = document.getElementById('ocr-detail-list');
    const receiptInput = document.getElementById('receipt-file');
    const ocrEndpoint = @json(route('ocr.scan'));
    const csrfToken = @json(csrf_token());
    const supplierSelect = document.querySelector('select[name="supplier_code"]');
    const paymentTypeSelect = document.querySelector('select[name="payment_type"]');
    const transactionDateInput = document.querySelector('input[name="transaction_date"]');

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
        const taxMode = taxModeSelect.value;
        const taxRate = taxMode === 'non_tax' ? 0 : Math.max(0, Number(taxRateInput.value || 0));
        const baseAmount = Math.max(0, beforeDiscount - discount);
        const round2 = (value) => Math.round(value * 100) / 100;

        let dpp = baseAmount;
        let tax = 0;
        let total = baseAmount;

        if (taxMode === 'exclusive') {
            tax = round2(baseAmount * taxRate / 100);
            total = baseAmount + tax;
        } else if (taxMode === 'inclusive') {
            tax = round2(baseAmount * taxRate / (100 + taxRate));
            dpp = round2(baseAmount - tax);
            total = baseAmount;
        }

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
    taxRateInput.addEventListener('input', recalculate);
    taxModeSelect.addEventListener('change', recalculate);

    function setOcrStatus(message, state) {
        ocrStatus.textContent = message || '';
        ocrStatus.hidden = !message;
        ocrStatus.className = 'ocr-status' + (state ? ` is-${state}` : '');
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[char]));
    }

    function renderOcrDetails(result) {
        const data = result.data || {};
        const lines = [];

        if (data.supplier_name) {
            lines.push(result.supplier
                ? `Supplier terdeteksi: ${data.supplier_name} → cocok dengan ${result.supplier.supplier_name} (${result.supplier.supplier_code})`
                : `Supplier terdeteksi: ${data.supplier_name} → belum cocok dengan master supplier`);
        }

        if (data.invoice_number) {
            lines.push(`Nomor faktur: ${data.invoice_number}`);
        }

        if (data.due_date) {
            lines.push(`Jatuh tempo: ${data.due_date}`);
        }

        if (data.tax_mode) {
            const rate = data.tax_rate !== null && data.tax_rate !== undefined ? ` ${data.tax_rate}%` : '';
            lines.push(`Mode pajak: ${data.tax_mode}${rate}`);
        }

        if (Array.isArray(result.items) && result.items.length > 0) {
            lines.push(`Barang: ${result.summary.items_matched} cocok, ${result.summary.items_unmatched} perlu dipilih manual.`);
        }

        ocrDetail.innerHTML = lines.map((line) => `<li>${escapeHtml(line)}</li>`).join('');
        ocrDetail.hidden = lines.length === 0;
    }

    function applyOcrResult(result) {
        const data = result.data || {};

        if (data.transaction_date) transactionDateInput.value = data.transaction_date;
        if (data.due_date) dueDateInput.value = data.due_date;
        if (data.payment_type) paymentTypeSelect.value = data.payment_type;
        if (data.tax_mode && [...taxModeSelect.options].some((option) => option.value === data.tax_mode)) {
            taxModeSelect.value = data.tax_mode;
        }
        if (data.tax_rate !== null && data.tax_rate !== undefined) taxRateInput.value = data.tax_rate;
        if (result.supplier?.supplier_code) supplierSelect.value = result.supplier.supplier_code;
        if (data.shipping_cost !== null && data.shipping_cost !== undefined) shippingInput.value = data.shipping_cost;
        if (data.purchase_discount !== null && data.purchase_discount !== undefined) discountInput.value = data.purchase_discount;

        const items = Array.isArray(result.items)
            ? result.items.filter((item) => item.product_name || item.product_code)
            : [];

        if (items.length > 0) {
            root.innerHTML = '';
            items.forEach((item) => {
                addRow();
                const row = root.lastElementChild;
                const select = row.querySelector('.item-product');

                if (item.product_code) select.value = item.product_code;
                if (item.quantity !== null && item.quantity !== undefined) row.querySelector('.item-quantity').value = item.quantity;
                if (item.unit_price !== null && item.unit_price !== undefined) row.querySelector('.item-price').value = item.unit_price;

                const hint = document.createElement('small');
                hint.className = 'error';
                hint.textContent = select.value
                    ? `Barang OCR: ${item.product_name || item.product_code} — dipetakan ke master ${select.options[select.selectedIndex]?.textContent?.trim() || ''}`
                    : `Barang "${item.product_name || 'tanpa nama'}" belum cocok dengan master barang. Pilih barang yang sesuai.`;
                row.querySelector('.item-row-footer').prepend(hint);
            });
        }

        recalculate();
    }

    ocrButton.addEventListener('click', async () => {
        const file = receiptInput.files && receiptInput.files[0];

        if (!file) {
            setOcrStatus('Pilih file bukti transaksi pada kolom upload terlebih dahulu.', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('document_type', 'purchase');

        ocrButton.disabled = true;
        setOcrStatus('Memindai dokumen dengan OCR AI... Mohon tunggu.', 'loading');
        ocrDetail.hidden = true;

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
            setOcrStatus('Hasil OCR berhasil diterapkan. Periksa kembali data sebelum menyimpan.', 'success');
        } catch (error) {
            setOcrStatus(error.message || 'Pemindaian dokumen gagal. Silakan coba lagi.', 'error');
        } finally {
            ocrButton.disabled = false;
        }
    });

    addRow();
})();
</script>
@endsection
