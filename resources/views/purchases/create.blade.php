@extends('layouts.app', ['title' => 'Input Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Pembelian</h1>
        <p>PPN dihitung per barang menggunakan tarif masing-masing baris setelah alokasi diskon dan biaya angkut secara proporsional.</p>
    </div>
    <a class="button button-outline" href="{{ route('purchases.index') }}">Kembali</a>
</div>

<form class="panel form transaction-form" method="post" enctype="multipart/form-data" action="{{ route('purchases.store') }}" id="purchase-form">
    @csrf

    <div class="form-grid">
        <label>Tanggal Pembelian
            <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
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
            <input type="date" name="due_date" id="purchase-due-date" value="{{ old('due_date') }}" min="{{ old('transaction_date', now()->toDateString()) }}">
            <small>Opsional, biasanya diisi untuk pembelian kredit.</small>
        </label>
        <label>Biaya Angkut (Rp)
            <input type="number" name="shipping_cost" id="shipping-cost" min="0" step="0.01" value="{{ old('shipping_cost', 0) }}">
        </label>
        <label>Diskon Pembelian (Rp)
            <input type="number" name="purchase_discount" id="purchase-discount" min="0" step="0.01" value="{{ old('purchase_discount', 0) }}">
            <small>Diskon nominal seluruh faktur, dialokasikan proporsional ke semua barang.</small>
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
                <p class="field-hint">Pilih dokumen pada kolom upload di atas, lalu klik Scan. Supplier, tanggal, jatuh tempo, tipe bayar, ongkir, diskon, baris barang, dan tarif PPN tiap barang akan diisi otomatis. File yang sudah dipilih tetap tersimpan saat Anda menekan Simpan.</p>
            </div>
            <button type="button" class="button button-outline" id="ocr-scan-button">Scan Bukti dengan OCR AI</button>
        </div>
        <p class="ocr-status" id="ocr-status" role="status" hidden></p>
        <ul class="ocr-detail-list" id="ocr-detail-list" hidden></ul>
        <div class="tax-warning" id="tax-conflict-warning" role="alert" hidden></div>
    </div>

    <div class="form-section-heading">
        <h2>Detail Barang</h2>
        <p>Masukkan kuantitas, harga beli, dan pengaturan pajak per barang sesuai faktur pemasok. Pajak mengikuti master barang; pilih tarif khusus untuk mengubah persentase per baris.</p>
    </div>

    <div id="purchase-items" class="repeat-rows"></div>

    <template id="purchase-item-template">
        <div class="repeat-row transaction-item-row">
            <label>Barang
                <select name="items[__INDEX__][product_code]" class="item-product" required>
                    <option value="">Pilih barang</option>
                    @foreach($products as $product)
                        <option value="{{ $product->code }}" data-unit="{{ $product->unit }}" data-tax-id="{{ $product->tax_id }}" data-tax-rate="{{ $product->tax_rate }}">
                            {{ $product->name }} — {{ $product->code }} · {{ $product->tax?->name ?? ((float) $product->tax_rate > 0 ? 'PPN '.number_format((float) $product->tax_rate, 2, ',', '.').'%' : 'Non-PPN') }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Jumlah
                <input type="number" name="items[__INDEX__][quantity]" class="item-quantity" min="0.01" step="0.01" required>
            </label>
            <label>Harga Beli Satuan (Rp)
                <input type="number" name="items[__INDEX__][unit_price]" class="item-price" min="0.01" step="0.01" required>
            </label>
            <div class="item-row-footer">
                <label class="item-tax-toggle">
                    <select name="items[__INDEX__][tax_id]" class="item-tax-id" aria-label="Pajak barang">
                        <option value="">Non-PPN / Tanpa Pajak</option>
                        @foreach($taxes as $tax)
                            <option value="{{ $tax->id }}" data-rate="{{ $tax->rate }}">{{ $tax->name }} ({{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%)</option>
                        @endforeach
                        <option value="__custom__">Tarif Khusus (Input Manual)</option>
                    </select>
                    <input type="number" name="items[__INDEX__][tax_rate]" class="item-tax-rate" min="0" max="100" step="0.01" value="0" required>
                    <span class="item-tax-label">PPN (%)</span>
                </label>
                <small class="item-subtotal">Subtotal: Rp 0,00</small>
                <button type="button" class="button button-outline remove-item">Hapus Baris</button>
            </div>
        </div>
    </template>

    <button type="button" class="button secondary" id="add-purchase-item">Tambah Barang</button>

    <div class="transaction-summary">
        <div><span>Subtotal Barang</span><strong id="purchase-subtotal">Rp 0,00</strong></div>
        <div><span>Diskon Faktur</span><strong id="purchase-discount-value">Rp 0,00</strong></div>
        <div><span>Biaya Angkut</span><strong id="purchase-shipping-value">Rp 0,00</strong></div>
        <div><span>DPP Kena PPN</span><strong id="purchase-dpp-taxable">Rp 0,00</strong></div>
        <div><span>DPP Non-PPN</span><strong id="purchase-dpp-non-taxable">Rp 0,00</strong></div>
        <div><span>Total PPN</span><strong id="purchase-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Akhir</span><strong id="purchase-total">Rp 0,00</strong></div>
        <small>DPP tiap baris adalah nilai bersih setelah diskon dan biaya angkut dialokasikan proporsional. Total PPN adalah akumulasi DPP baris dikalikan tarif PPN baris. Total Akhir = Subtotal Barang − Diskon + Biaya Angkut + Total PPN. Nilai final dihitung ulang oleh server.</small>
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
    const warning = document.getElementById('purchase-discount-warning');
    const submitButton = document.getElementById('submit-purchase');
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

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
        const availableTax = taxId !== null && taxId !== undefined && taxId !== '' && [...select.options].some((option) => option.value === String(taxId));
        const missingTax = taxId !== null && taxId !== undefined && taxId !== '';
        select.value = availableTax ? String(taxId) : (missingTax || forceCustom ? '__custom__' : '');
        select.disabled = forceCustom || missingTax || select.value === '__custom__';
        input.value = rate ?? (availableTax ? select.selectedOptions[0]?.dataset.rate : 0) ?? 0;
        syncTaxLabels();
    }

    function syncTaxLabels() {
        root.querySelectorAll('.transaction-item-row').forEach((row) => {
            const rate = normalizeRate(row.querySelector('.item-tax-rate').value);
            row.querySelector('.item-tax-toggle').classList.toggle('is-non-tax', rate === 0);
        });
    }

    function recalculate() {
        const rows = [...root.querySelectorAll('.transaction-item-row')];
        let subtotal = 0;
        const lineTotals = rows.map((row) => {
            const quantity = Math.max(0, Number(row.querySelector('.item-quantity').value || 0));
            const price = Math.max(0, Number(row.querySelector('.item-price').value || 0));
            const lineTotal = quantity * price;
            subtotal += lineTotal;
            return lineTotal;
        });

        const shipping = Math.max(0, Number(shippingInput.value || 0));
        const discount = Math.max(0, Number(discountInput.value || 0));
        const beforeDiscount = subtotal + shipping;
        const invalidDiscount = discount > beforeDiscount + 0.00001;
        const netTotal = round2(Math.max(0, beforeDiscount - discount));
        const factor = subtotal > 0 ? netTotal / subtotal : 0;
        const positiveIndexes = rows.map((row, index) => lineTotals[index] > 0 ? index : -1).filter((index) => index >= 0);

        let dppTaxable = 0;
        let dppNonTaxable = 0;
        let tax = 0;
        let allocatedNet = 0;
        rows.forEach((row, index) => {
            const lineTotal = lineTotals[index];
            const position = positiveIndexes.indexOf(index);
            const net = position < 0
                ? 0
                : (position === positiveIndexes.length - 1
                    ? round2(netTotal - allocatedNet)
                    : round2(lineTotal * factor));
            if (position >= 0) allocatedNet += net;
            const rate = normalizeRate(row.querySelector('.item-tax-rate').value);
            const lineTax = round2(net * rate / 100);
            tax += lineTax;
            if (rate > 0) dppTaxable += net;
            else dppNonTaxable += net;
            row.querySelector('.item-subtotal').textContent = `Subtotal: ${money.format(lineTotal)} · Nilai bersih: ${money.format(net)} · PPN: ${money.format(lineTax)}`;
        });

        dppTaxable = round2(dppTaxable);
        dppNonTaxable = round2(netTotal - dppTaxable);
        tax = round2(tax);

        document.getElementById('purchase-subtotal').textContent = money.format(subtotal);
        document.getElementById('purchase-shipping-value').textContent = money.format(shipping);
        document.getElementById('purchase-discount-value').textContent = money.format(discount);
        document.getElementById('purchase-dpp-taxable').textContent = money.format(dppTaxable);
        document.getElementById('purchase-dpp-non-taxable').textContent = money.format(dppNonTaxable);
        document.getElementById('purchase-tax').textContent = money.format(tax);
        document.getElementById('purchase-total').textContent = money.format(round2(netTotal + tax));
        warning.hidden = !invalidDiscount;
        submitButton.disabled = invalidDiscount || rows.length === 0;
    }

    root.addEventListener('input', (event) => {
        if (event.target.matches('.item-tax-rate')) {
            const row = event.target.closest('.transaction-item-row');
            const select = row.querySelector('.item-tax-id');
            const option = select.selectedOptions[0];
            if (select.value === '__custom__') {
                select.disabled = true;
            } else if (!select.disabled && select.value && Number(option?.dataset.rate) !== normalizeRate(event.target.value)) {
                select.value = '__custom__';
                select.disabled = true;
            }
            syncTaxLabels();
        }
        recalculate();
    });
    root.addEventListener('change', (event) => {
        const row = event.target.closest('.transaction-item-row');
        if (event.target.matches('.item-product')) {
            const option = event.target.selectedOptions[0];
            setLineTax(row, option?.dataset.taxId ?? '', option?.dataset.taxRate ?? 0);
        } else if (event.target.matches('.item-tax-id')) {
            const select = event.target;
            if (select.value === '__custom__') {
                select.disabled = true;
                row.querySelector('.item-tax-rate').focus();
            } else {
                select.disabled = false;
                row.querySelector('.item-tax-rate').value = select.selectedOptions[0]?.dataset.rate ?? 0;
            }
            syncTaxLabels();
        } else return;
        recalculate();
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

        if (data.invoice_number) lines.push(`Nomor faktur: ${data.invoice_number}`);
        if (data.due_date) lines.push(`Jatuh tempo: ${data.due_date}`);

        if (data.tax_mode) {
            const rate = data.tax_rate !== null && data.tax_rate !== undefined ? ` ${data.tax_rate}%` : '';
            lines.push(`Mode pajak pada dokumen: ${data.tax_mode}${rate}`);
        }

        if (Array.isArray(result.items) && result.items.length > 0) {
            const summary = result.summary || {};
            lines.push(`Barang: ${summary.items_matched} cocok, ${summary.items_unmatched} perlu dipilih manual.`);
            lines.push(`${summary.items_taxable} barang kena PPN, ${summary.items_non_taxable} barang Non-PPN sesuai tarif master/dokumen.`);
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

        taxWarning.innerHTML = `<strong>Tarif PPN pada dokumen berbeda dari master data. Periksa PPN (%) tiap barang sebelum menyimpan:</strong><ul>${
            conflicts.map((item) => {
                const documentRate = item.document_tax_rate ?? 'tidak terbaca';
                const masterRate = item.master_tax_rate ?? item.tax_rate ?? 0;
                return `<li>${escapeHtml(item.product_name || item.product_code)} — dokumen: ${escapeHtml(documentRate)}%; master ${escapeHtml(item.system_product_name || '')}: ${escapeHtml(masterRate)}%. Baris diisi mengikuti master (${escapeHtml(masterRate)}%).</li>`;
            }).join('')
        }</ul>`;
        taxWarning.hidden = false;
    }

    function applyOcrResult(result) {
        const data = result.data || {};

        if (data.transaction_date) transactionDateInput.value = data.transaction_date;
        if (data.due_date) dueDateInput.value = data.due_date;
        syncDueDateMinimum();
        if (data.payment_type) paymentTypeSelect.value = data.payment_type;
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
                setLineTax(row, item.tax_id ?? (item.matched ? select.selectedOptions[0]?.dataset.taxId : null), item.tax_rate ?? 0, !item.matched);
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

        syncTaxLabels();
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
