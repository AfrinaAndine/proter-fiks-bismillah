@extends('layouts.app', ['title' => 'Input Retur Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Retur Pembelian</h1>
        <p>Retur pembelian tetap memerlukan verifikasi Kepala Admin. Tarif PPN tiap barang mengikuti baris faktur asal dan dihitung dari nilai bersih barang yang diretur.</p>
    </div>
    <a class="button button-outline" href="{{ route('purchase-returns.index') }}">Kembali</a>
</div>

<form class="panel form transaction-form" method="post" action="{{ route('purchase-returns.store') }}" enctype="multipart/form-data" id="purchase-return-form">
    @csrf

    <div class="form-grid">
        <label class="span-2">Faktur Pembelian
            <select name="purchase_invoice_number" id="source-purchase" required>
                <option value="">Pilih faktur pembelian</option>
                @foreach($availablePurchases as $purchase)
                    <option value="{{ $purchase['id'] }}" @selected(old('purchase_invoice_number') === $purchase['id'])>
                        {{ $purchase['label'] }} · {{ $purchase['date'] }}
                    </option>
                @endforeach
            </select>
            @error('purchase_invoice_number')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Tanggal Retur
            <input type="date" lang="id" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label class="span-2">Alasan Retur
            <textarea name="reason" rows="2" maxlength="1000" placeholder="Contoh: barang rusak, tidak sesuai pesanan, kedaluwarsa">{{ old('reason') }}</textarea>
            @error('reason')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label class="span-2">Upload Faktur Retur Pembelian <span style="color: #dc2626;">*</span>
            <input type="file" id="return-invoice-file" name="return_invoice_file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            <small class="field-hint">Unggah faktur retur dari pemasok. Wajib diisi. Format PDF, JPG, JPEG, atau PNG; ukuran maksimal 5 MB.</small>
            @error('return_invoice_file')<small class="error">{{ $message }}</small>@enderror
        </label>
    </div>

    <div class="ocr-panel">
        <div class="ocr-panel-head">
            <div>
                <strong>Pemindaian Bukti dengan OCR AI</strong>
                <p class="field-hint">Pilih faktur retur pada kolom upload di atas, lalu klik Scan. Sistem akan mencocokkan faktur pembelian sumber dan mengisi tanggal serta jumlah barang yang diretur. File yang sudah dipilih tetap tersimpan saat Anda mengajukan retur.</p>
            </div>
            <button type="button" class="button button-outline" id="ocr-scan-button">Scan Bukti dengan OCR AI</button>
        </div>
        <p class="ocr-status" id="ocr-status" role="status" hidden></p>
        <ul class="ocr-detail-list" id="ocr-detail-list" hidden></ul>
        <div class="tax-warning" id="tax-conflict-warning" role="alert" hidden></div>
    </div>

    <div class="form-section-heading">
        <h2>Barang yang Diretur</h2>
        <p>Daftar barang mengikuti faktur asal. Barang yang telah masuk retur pending atau verified tidak dapat dipilih kembali melebihi kuantitas asal.</p>
    </div>

    <div id="return-items" class="repeat-rows">
        <div class="repeat-row return-item-row">
            <label>Barang pada Faktur
                <select name="items[0][product_code]" class="return-product" disabled>
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>
            <label>Jumlah Retur
                <input type="number" name="items[0][quantity]" class="return-quantity" step="any" disabled>
                <small class="field-hint">Pilih barang untuk melihat batas jumlah.</small>
            </label>
            <div class="return-tax">
                <span>Pajak Faktur Asal</span>
                <select class="return-tax-id" disabled aria-label="Pajak faktur asal"><option>—</option></select>
                <input type="number" class="return-tax-rate" value="0" min="0" max="100" step="0.01" readonly aria-readonly="true">
                <span class="badge badge-muted return-tax-badge">—</span>
                <small class="field-hint">Tidak dapat diubah; PPN retur mengikuti tarif baris faktur asal.</small>
            </div>
        </div>
    </div>

    @if($errors->has('items') || $errors->has('items.*'))
        <div class="error-summary">
            @foreach(array_unique(array_merge($errors->get('items'), \Illuminate\Support\Arr::flatten($errors->get('items.*')))) as $message)
                <small class="error">{{ $message }}</small>
            @endforeach
        </div>
    @endif
    <div class="transaction-summary" style="margin-top:1rem">
        <div><span>Subtotal Barang Diretur</span><strong id="return-subtotal">Rp 0,00</strong></div>
        <div><span>DPP Kena PPN</span><strong id="return-dpp">Rp 0,00</strong></div>
        <div><span>DPP Non-PPN</span><strong id="return-dpp-non-taxable">Rp 0,00</strong></div>
        <div><span>Total PPN</span><strong id="return-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Retur</span><strong id="return-total">Rp 0,00</strong></div>
        <small>DPP memperhitungkan alokasi biaya angkut dan diskon faktur asal secara proporsional. Total PPN dihitung dari tarif masing-masing baris, bukan menyalin nominal PPN faktur asal. Nilai final dihitung ulang oleh server.</small>
    </div>

    <div class="form-actions">
        <button type="button" class="button secondary" id="add-return-row" disabled>Tambah Barang</button>
        <button type="submit">Ajukan Retur untuk Verifikasi</button>
    </div>
</form>

<script>
(() => {
    const invoices = @json($availablePurchases);
    const invoiceSelect = document.getElementById('source-purchase');
    const rowsRoot = document.getElementById('return-items');
    const addButton = document.getElementById('add-return-row');
    const ocrButton = document.getElementById('ocr-scan-button');
    const ocrStatus = document.getElementById('ocr-status');
    const ocrDetail = document.getElementById('ocr-detail-list');
    const taxWarning = document.getElementById('tax-conflict-warning');
    const returnInvoiceInput = document.getElementById('return-invoice-file');
    const ocrEndpoint = @json(route('ocr.scan'));
    const csrfToken = @json(csrf_token());
    const transactionDateInput = document.querySelector('input[name="transaction_date"]');

    const escapeText = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));

    const round2 = (value) => Math.round(value * 100) / 100;

    function selectedInvoice() {
        return invoices.find((invoice) => invoice.id === invoiceSelect.value);
    }

    function createRow(index) {
        const row = document.createElement('div');
        row.className = 'repeat-row return-item-row';
        row.innerHTML = `
            <label>Barang pada Faktur
                <select name="items[${index}][product_code]" class="return-product" disabled>
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>
            <label>Jumlah Retur
                <input type="number" name="items[${index}][quantity]" class="return-quantity" step="any" disabled>
                <small class="field-hint">Pilih barang untuk melihat batas jumlah.</small>
            </label>
            <div class="return-tax">
                <span>Pajak Faktur Asal</span>
                <select class="return-tax-id" disabled aria-label="Pajak faktur asal"><option>—</option></select>
                <input type="number" class="return-tax-rate" value="0" min="0" max="100" step="0.01" readonly aria-readonly="true">
                <span class="badge badge-muted return-tax-badge">—</span>
                <small class="field-hint">Tidak dapat diubah; PPN retur mengikuti tarif baris faktur asal.</small>
            </div>
        `;
        return row;
    }

    function setTaxBadge(row, rate, taxName = 'Non-PPN') {
        const badge = row.querySelector('.return-tax-badge');
        const taxSelect = row.querySelector('.return-tax-id');
        row.querySelector('.return-tax-rate').value = rate ?? 0;
        taxSelect.innerHTML = `<option>${escapeText(rate === null ? '—' : taxName)}</option>`;
        badge.textContent = rate === null ? '—' : (rate > 0 ? `PPN ${rate}%` : 'Non-PPN (0%)');
        badge.classList.toggle('badge-muted', !rate);
    }

    function refreshRows() {
        const invoice = selectedInvoice();
        const products = invoice?.products ?? [];

        rowsRoot.querySelectorAll('.return-item-row').forEach((row) => {
            const select = row.querySelector('.return-product');
            const quantity = row.querySelector('.return-quantity');
            const hint = row.querySelector('.field-hint');

            select.innerHTML = '<option value="">Pilih barang</option>' + products.map((product) => {
                const unit = product.unit ? ` ${escapeText(product.unit)}` : '';
                const rate = Number(product.tax_rate || 0);
                return `<option value="${escapeText(product.code)}" data-available="${product.available_quantity}" data-price="${product.unit_price}" data-tax-id="${escapeText(product.tax_id ?? '')}" data-tax-name="${escapeText(product.tax_name ?? 'Non-PPN')}" data-tax-rate="${rate}">
                    ${escapeText(product.name)} · ${escapeText(product.code)} · sisa ${product.available_quantity}${unit}${rate > 0 ? ` · PPN ${rate}%` : ' · Non-PPN'}
                </option>`;
            }).join('');

            select.disabled = !invoice || products.length === 0;
            quantity.disabled = !invoice || products.length === 0;
            quantity.value = '';
            quantity.removeAttribute('max');
            setTaxBadge(row, null);
            hint.textContent = !invoice
                ? 'Pilih faktur terlebih dahulu.'
                : (products.length ? 'Pilih barang untuk melihat batas jumlah.' : 'Tidak ada barang tersisa untuk diretur dari faktur ini.');
        });

        addButton.disabled = !invoice || products.length === 0;
        syncDuplicateOptions();
        recalculateReturn();
    }

    function syncDuplicateOptions() {
        const selects = [...rowsRoot.querySelectorAll('.return-product')];
        selects.forEach((select) => {
            const selectedCodes = selects
                .filter((other) => other !== select && other.value)
                .map((other) => other.value);

            [...select.options].forEach((option) => {
                option.disabled = option.value !== '' && selectedCodes.includes(option.value);
            });
        });
    }

    rowsRoot.addEventListener('change', (event) => {
        if (!event.target.matches('.return-product')) return;
        const option = event.target.selectedOptions[0];
        const row = event.target.closest('.return-item-row');
        const quantity = row.querySelector('.return-quantity');
        const hint = row.querySelector('.field-hint');
        const max = option?.dataset.available ?? '';

        quantity.value = '';
        if (max) {
            hint.textContent = `Maksimum yang masih dapat diretur: ${max}`;
        } else {
            quantity.removeAttribute('max');
            hint.textContent = 'Pilih barang untuk melihat batas jumlah.';
        }
        setTaxBadge(row, option?.dataset.taxRate === undefined ? null : Number(option.dataset.taxRate), option?.dataset.taxName);
        syncDuplicateOptions();
        recalculateReturn();
    });

    rowsRoot.addEventListener('input', (event) => {
        if (event.target.matches('.return-quantity')) recalculateReturn();
    });

    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function recalculateReturn() {
        const invoice = selectedInvoice();
        let gross = 0;
        const lines = [];
        rowsRoot.querySelectorAll('.return-item-row').forEach((row) => {
            const select = row.querySelector('.return-product');
            const option = select.selectedOptions[0];
            const quantity = Number(row.querySelector('.return-quantity').value || 0);
            const lineGross = Math.max(0, quantity) * Math.max(0, Number(option?.dataset.price || 0));
            gross += lineGross;
            lines.push({ gross: lineGross, rate: Number(row.querySelector('.return-tax-rate').value || 0) });
        });

        const originalGross = Number(invoice?.gross_subtotal || 0);
        const factor = invoice && originalGross > 0 ? Number(invoice.net_subtotal || 0) / originalGross : 0;
        const netTotal = round2(gross * factor);
        const positiveIndexes = lines.map((line, index) => line.gross > 0 ? index : -1).filter((index) => index >= 0);
        let allocatedNet = 0;
        let dppTaxable = 0;
        let tax = 0;
        lines.forEach((line, index) => {
            const position = positiveIndexes.indexOf(index);
            const net = position < 0
                ? 0
                : (position === positiveIndexes.length - 1
                    ? round2(netTotal - allocatedNet)
                    : round2(line.gross * factor));
            if (position >= 0) allocatedNet += net;
            if (line.rate > 0) dppTaxable += net;
            tax += round2(net * line.rate / 100);
        });
        dppTaxable = round2(dppTaxable);
        const dppNonTaxable = round2(netTotal - dppTaxable);
        tax = round2(tax);
        document.getElementById('return-subtotal').textContent = money.format(gross);
        document.getElementById('return-dpp').textContent = money.format(dppTaxable);
        document.getElementById('return-dpp-non-taxable').textContent = money.format(dppNonTaxable);
        document.getElementById('return-tax').textContent = money.format(tax);
        document.getElementById('return-total').textContent = money.format(round2(netTotal + tax));
    }

    invoiceSelect.addEventListener('change', () => { refreshRows(); recalculateReturn(); });
    addButton.addEventListener('click', () => {
        rowsRoot.appendChild(createRow(rowsRoot.querySelectorAll('.return-item-row').length));
        refreshRows();
    });

    function setOcrStatus(message, state) {
        ocrStatus.textContent = message || '';
        ocrStatus.hidden = !message;
        ocrStatus.className = 'ocr-status' + (state ? ` is-${state}` : '');
    }

    function normalizeText(value) {
        return String(value ?? '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function findMatchingInvoice(result) {
        const supplierName = normalizeText(result.supplier?.supplier_name || result.data?.supplier_name);
        const itemCodes = (result.items || [])
            .map((item) => item.product_code)
            .filter((code) => Boolean(code));

        let bestInvoice = null;
        let bestScore = 0;

        invoices.forEach((invoice) => {
            const invoiceSupplier = normalizeText(invoice.supplier);
            let score = 0;

            if (supplierName && invoiceSupplier) {
                if (invoiceSupplier === supplierName) {
                    score += 5;
                } else if (invoiceSupplier.includes(supplierName) || supplierName.includes(invoiceSupplier)) {
                    score += 3;
                }
            }

            itemCodes.forEach((code) => {
                if ((invoice.products || []).some((product) => product.code === code)) score += 2;
            });

            if (score > bestScore) {
                bestScore = score;
                bestInvoice = invoice;
            }
        });

        return bestScore > 0 ? bestInvoice : null;
    }

    function applyReturnOcr(result) {
        const data = result.data || {};

        if (data.transaction_date) transactionDateInput.value = data.transaction_date;

        const invoice = findMatchingInvoice(result);
        if (!invoice) return false;

        invoiceSelect.value = String(invoice.id);

        const seen = new Set();
        const matchedItems = [];

        (result.items || []).forEach((item) => {
            if (!item.product_code || seen.has(item.product_code)) return;
            const product = (invoice.products || []).find((candidate) => candidate.code === item.product_code);
            if (!product) return;

            seen.add(item.product_code);
            matchedItems.push({ ...item, available_quantity: Number(product.available_quantity || 0) });
        });

        rowsRoot.innerHTML = '';
        for (let index = 0; index < Math.max(1, matchedItems.length); index += 1) {
            rowsRoot.appendChild(createRow(index));
        }
        refreshRows();

        matchedItems.forEach((item, index) => {
            const row = rowsRoot.querySelectorAll('.return-item-row')[index];
            if (!row) return;

            const select = row.querySelector('.return-product');
            const quantity = row.querySelector('.return-quantity');
            select.value = item.product_code;
            select.dispatchEvent(new Event('change', { bubbles: true }));

            const maximum = Math.max(0, item.available_quantity);
            const value = Math.min(Number(item.quantity || 0), maximum);
            quantity.value = value > 0 ? value : '';
        });

        syncDuplicateOptions();
        recalculateReturn();

        return true;
    }

    function renderOcrDetails(result, invoiceFound) {
        const data = result.data || {};
        const lines = [];

        if (data.supplier_name) lines.push(`Supplier terdeteksi: ${data.supplier_name}`);
        if (data.invoice_number) lines.push(`Nomor faktur retur: ${data.invoice_number}`);

        lines.push(invoiceFound
            ? 'Faktur pembelian sumber berhasil dicocokkan; jumlah retur terisi sesuai sisa yang dapat diretur.'
            : 'Faktur pembelian sumber belum dapat dicocokkan otomatis. Pilih faktur secara manual.');

        if (Array.isArray(result.items) && result.items.length > 0) {
            const summary = result.summary || {};
            lines.push(`Barang terdeteksi: ${summary.items_matched} cocok dengan master, ${summary.items_unmatched} tidak dikenali.`);
            lines.push(`${summary.items_taxable} barang kena PPN, ${summary.items_non_taxable} barang Non-PPN. Tarif PPN retur tetap mengikuti baris faktur asal.`);
        }

        ocrDetail.innerHTML = lines.map((line) => `<li>${escapeText(line)}</li>`).join('');
        ocrDetail.hidden = false;
    }

    function renderTaxConflicts(result) {
        const invoice = selectedInvoice();
        const conflicts = (result.items || [])
            .map((item) => ({ item, product: (invoice?.products || []).find((candidate) => candidate.code === item.product_code) }))
            .filter(({ item, product }) => product && item.tax_conflict);

        if (conflicts.length === 0) {
            taxWarning.hidden = true;
            taxWarning.innerHTML = '';
            return;
        }

        taxWarning.innerHTML = `<strong>Tarif PPN pada faktur retur berbeda dari baris faktur asal. Periksa sebelum mengajukan:</strong><ul>${
            conflicts.map(({ item, product }) => {
                const documentRate = item.document_tax_rate ?? 'tidak terbaca';
                const sourceRate = Number(product.tax_rate || 0);
                return `<li>${escapeText(item.product_name || product.code)} — dokumen retur: ${escapeText(documentRate)}%; faktur asal: ${sourceRate}%. Retur mengikuti faktur asal (${sourceRate}%).</li>`;
            }).join('')
        }</ul>`;
        taxWarning.hidden = false;
    }

    ocrButton.addEventListener('click', async () => {
        const file = returnInvoiceInput.files && returnInvoiceInput.files[0];

        if (!file) {
            setOcrStatus('Pilih file faktur retur pada kolom upload terlebih dahulu.', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('document_type', 'purchase_return');
        if (invoiceSelect.value) formData.append('purchase_invoice_number', invoiceSelect.value);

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

            const invoiceFound = applyReturnOcr(payload.result || {});
            renderOcrDetails(payload.result || {}, invoiceFound);
            renderTaxConflicts(payload.result || {});
            setOcrStatus('Hasil OCR diterapkan. Periksa faktur sumber dan jumlah retur sebelum mengajukan.', 'success');
        } catch (error) {
            setOcrStatus(error.message || 'Pemindaian dokumen gagal. Silakan coba lagi.', 'error');
        } finally {
            ocrButton.disabled = false;
        }
    });

    if (invoiceSelect.value) refreshRows();
    recalculateReturn();
})();
</script>
@endsection
