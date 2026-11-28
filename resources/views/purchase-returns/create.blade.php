@extends('layouts.app', ['title' => 'Input Retur Pembelian'])

@section('content')
<div class="toolbar">
    <div>
        <h1>Input Retur Pembelian</h1>
        <p>Retur pembelian tetap memerlukan verifikasi Kepala Admin. PPN 11% dihitung dari DPP nilai barang yang diretur.</p>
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
        </label>
        <label>Tanggal Retur
            <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
        </label>
        <label class="span-2">Alasan Retur
            <textarea name="reason" rows="2" required maxlength="1000">{{ old('reason') }}</textarea>
        </label>
        <label class="span-2">Upload Faktur Retur Pembelian (Opsional)
            <input type="file" name="return_invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
            <small class="field-hint">Unggah faktur retur dari pemasok. Format PDF, JPG, JPEG, PNG, atau WEBP; ukuran maksimal 10 MB.</small>
        </label>
    </div>

    <div class="form-section-heading">
        <h2>Barang yang Diretur</h2>
        <p>Daftar barang mengikuti faktur asal. Barang yang telah masuk retur pending atau verified tidak dapat dipilih kembali melebihi kuantitas asal.</p>
    </div>

    <div id="return-items" class="repeat-rows">
        <div class="repeat-row return-item-row">
            <label>Barang pada Faktur
                <select name="items[0][product_code]" class="return-product" required disabled>
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>
            <label>Jumlah Retur
                <input type="number" name="items[0][quantity]" class="return-quantity" min="0.01" step="0.01" required disabled>
                <small class="field-hint">Pilih barang untuk melihat batas jumlah.</small>
            </label>
        </div>
    </div>


    <div class="transaction-summary" style="margin-top:1rem">
        <div><span>Subtotal Barang Diretur</span><strong id="return-subtotal">Rp 0,00</strong></div>
        <div><span>Dasar Pengenaan Pajak (DPP)</span><strong id="return-dpp">Rp 0,00</strong></div>
        <div><span id="return-tax-label">PPN</span><strong id="return-tax">Rp 0,00</strong></div>
        <div class="transaction-grand-total"><span>Total Retur</span><strong id="return-total">Rp 0,00</strong></div>
        <small>DPP retur memperhitungkan alokasi biaya angkut dan diskon faktur asal secara proporsional. PPN 11% dihitung dari DPP retur, bukan menyalin nominal PPN faktur asal. Nilai final dihitung ulang oleh server.</small>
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

    const escapeText = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));

    function selectedInvoice() {
        return invoices.find((invoice) => invoice.id === invoiceSelect.value);
    }

    function createRow(index) {
        const row = document.createElement('div');
        row.className = 'repeat-row return-item-row';
        row.innerHTML = `
            <label>Barang pada Faktur
                <select name="items[${index}][product_code]" class="return-product" required disabled>
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>
            <label>Jumlah Retur
                <input type="number" name="items[${index}][quantity]" class="return-quantity" min="0.01" step="0.01" required disabled>
                <small class="field-hint">Pilih barang untuk melihat batas jumlah.</small>
            </label>
        `;
        return row;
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
                return `<option value="${escapeText(product.code)}" data-available="${product.available_quantity}" data-price="${product.unit_price}">
                    ${escapeText(product.name)} · ${escapeText(product.code)} · sisa ${product.available_quantity}${unit}
                </option>`;
            }).join('');

            select.disabled = !invoice || products.length === 0;
            quantity.disabled = !invoice || products.length === 0;
            quantity.value = '';
            quantity.removeAttribute('max');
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
            quantity.max = max;
            hint.textContent = `Maksimum yang masih dapat diretur: ${max}`;
        } else {
            quantity.removeAttribute('max');
            hint.textContent = 'Pilih barang untuk melihat batas jumlah.';
        }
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
        rowsRoot.querySelectorAll('.return-item-row').forEach((row) => {
            const select = row.querySelector('.return-product');
            const option = select.selectedOptions[0];
            const quantity = Number(row.querySelector('.return-quantity').value || 0);
            gross += Math.max(0, quantity) * Math.max(0, Number(option?.dataset.price || 0));
        });
        const ratio = invoice && Number(invoice.gross_subtotal) > 0 ? Math.min(1, gross / Number(invoice.gross_subtotal)) : 0;
        const dpp = Number(invoice?.taxable_base || 0) * ratio;
        const taxRate = 11;
        const tax = Math.round(dpp * taxRate) / 100;
        document.getElementById('return-subtotal').textContent = money.format(gross);
        document.getElementById('return-dpp').textContent = money.format(dpp);
        document.getElementById('return-tax-label').textContent = `PPN ${taxRate}%`;
        document.getElementById('return-tax').textContent = money.format(tax);
        document.getElementById('return-total').textContent = money.format(dpp + tax);
    }

    invoiceSelect.addEventListener('change', () => { refreshRows(); recalculateReturn(); });
    addButton.addEventListener('click', () => {
        rowsRoot.appendChild(createRow(rowsRoot.querySelectorAll('.return-item-row').length));
        refreshRows();
    });

    if (invoiceSelect.value) refreshRows();
    recalculateReturn();
})();
</script>
@endsection
