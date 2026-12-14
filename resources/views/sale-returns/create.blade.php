
@extends('layouts.app', ['title' => 'Input Retur Penjualan'])

@section('content')

<style>
    #sale-return-form .form-grid,
    #sale-return-form .return-item-row {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 1.2rem;
        align-items: start;
        width: 100%;
    }

    #sale-return-form .form-grid > label,
    #sale-return-form .return-item-row > label {
        display: block;
        width: 100%;
        min-width: 0;
        margin: 0;
    }

    #sale-return-form input,
    #sale-return-form select,
    #sale-return-form textarea {
        width: 100%;
        box-sizing: border-box;
    }

    /* Kotak barang dan alasan memiliki padding identik */
    #sale-return-form .return-item-row,
    #sale-return-form .return-reason-row {
        padding: 1.2rem;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-sizing: border-box;
        width: 100%;
    }

    #sale-return-form .return-reason-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.2rem;
        margin-top: 1.2rem;
        align-items: start;
    }

    #sale-return-form .return-reason-row label {
        display: block;
        width: 100%;
        min-width: 0;
        margin: 0;
    }

    #sale-return-form .return-reason-row textarea {
        width: 100%;
        box-sizing: border-box;
    }

    @media (max-width: 768px) {
        #sale-return-form .form-grid,
        #sale-return-form .return-item-row,
        #sale-return-form .return-reason-row {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<div class="toolbar">
    <div>
        <h1>Input Retur Penjualan</h1>
        <p>Retur penjualan langsung memperbarui stok FIFO dan jurnal saat disimpan. PPN 11% dihitung dari DPP nilai barang yang diretur.</p>
    </div>

    <a class="button button-outline" href="{{ route('sale-returns.index') }}">
        Kembali
    </a>
</div>

<form
    class="panel form transaction-form"
    method="post"
    action="{{ route('sale-returns.store') }}"
    id="sale-return-form"
>
    @csrf

    {{-- Faktur Penjualan dan Tanggal Retur --}}
    <div class="form-grid">

        <label>Faktur Penjualan
            <select name="sale_id" id="source-sale" required>
                <option value="">Pilih faktur penjualan</option>

                @foreach($availableSales as $sale)
                    <option
                        value="{{ $sale['id'] }}"
                        @selected(old('sale_id') === $sale['id'])
                    >
                        {{ $sale['label'] }} · {{ $sale['date'] }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>Tanggal Retur
            <input
                type="date"
                lang="id"
                name="transaction_date"
                value="{{ old('transaction_date', now()->toDateString()) }}"
                max="{{ now()->toDateString() }}"
                required
            >
        </label>

    </div>

    {{-- Barang yang Diretur --}}
    <div class="form-section-heading">
        <h2>Barang yang Diretur</h2>
        <p>Daftar barang mengikuti faktur asal. Jumlah retur diisi sesuai barang yang dikembalikan.</p>
    </div>

    <div id="return-items" class="repeat-rows">

        <div class="repeat-row return-item-row">

            <label>Barang pada Faktur
                <select
                    name="items[0][product_code]"
                    class="return-product"
                    required
                    disabled
                >
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>

            <label>Jumlah Retur
                <input
                    type="number"
                    name="items[0][quantity]"
                    class="return-quantity"
                    min="1"
                    step="1"
                    required
                    disabled
                >
            </label>

        </div>

    </div>

    {{-- Alasan Retur dengan posisi dan padding sama --}}
    <div class="return-reason-row">

        <label>Alasan Retur
            <textarea
                name="reason"
                rows="2"
                required
                maxlength="1000"
            >{{ old('reason') }}</textarea>
        </label>

    </div>

    {{-- Ringkasan Retur --}}
    <div class="transaction-summary" style="margin-top:1rem">

        <div>
            <span>Subtotal Barang Diretur</span>
            <strong id="return-subtotal">Rp 0,00</strong>
        </div>

        <div>
            <span>Dasar Pengenaan Pajak (DPP)</span>
            <strong id="return-dpp">Rp 0,00</strong>
        </div>

        <div>
            <span id="return-tax-label">PPN</span>
            <strong id="return-tax">Rp 0,00</strong>
        </div>

        <div class="transaction-grand-total">
            <span>Total Retur</span>
            <strong id="return-total">Rp 0,00</strong>
        </div>

        <small>
            DPP retur memperhitungkan diskon faktur asal secara proporsional.
            PPN 11% dihitung dari DPP retur, bukan menyalin nominal PPN faktur asal.
            Nilai final dihitung ulang oleh server.
        </small>

    </div>

    {{-- Tombol Aksi --}}
    <div class="form-actions">

        <button
            type="button"
            class="button secondary"
            id="add-return-row"
            disabled
        >
            Tambah Barang
        </button>

        <button type="submit">
            Simpan Retur dan Catat Jurnal
        </button>

    </div>

</form>

<script>
(() => {
    const invoices = @json($availableSales);
    const invoiceSelect = document.getElementById('source-sale');
    const rowsRoot = document.getElementById('return-items');
    const addButton = document.getElementById('add-return-row');

    const escapeText = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));

    function selectedInvoice() {
        return invoices.find((invoice) => invoice.id === invoiceSelect.value);
    }

    function createRow(index) {
        const row = document.createElement('div');

        row.className = 'repeat-row return-item-row';

        row.innerHTML = `
            <label>Barang pada Faktur
                <select
                    name="items[${index}][product_code]"
                    class="return-product"
                    required
                    disabled
                >
                    <option value="">Pilih faktur terlebih dahulu</option>
                </select>
            </label>

            <label>Jumlah Retur
                <input
                    type="number"
                    name="items[${index}][quantity]"
                    class="return-quantity"
                    min="1"
                    step="1"
                    required
                    disabled
                >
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

            select.innerHTML =
                '<option value="">Pilih barang</option>' +
                products.map((product) => {
                    const unit = product.unit
                        ? ` ${escapeText(product.unit)}`
                        : '';

                    return `
                        <option
                            value="${escapeText(product.code)}"
                            data-price="${product.unit_price}"
                        >
                            ${escapeText(product.name)}
                            · ${escapeText(product.code)}
                            · sisa ${product.available_quantity}${unit}
                        </option>
                    `;
                }).join('');

            select.disabled = !invoice || products.length === 0;
            quantity.disabled = !invoice || products.length === 0;
            quantity.value = '';
        });

        addButton.disabled = !invoice || products.length === 0;

        syncDuplicateOptions();
        recalculateReturn();
    }

    function syncDuplicateOptions() {
        const selects = [
            ...rowsRoot.querySelectorAll('.return-product')
        ];

        selects.forEach((select) => {
            const selectedCodes = selects
                .filter((other) => other !== select && other.value)
                .map((other) => other.value);

            [...select.options].forEach((option) => {
                option.disabled =
                    option.value !== '' &&
                    selectedCodes.includes(option.value);
            });
        });
    }

    rowsRoot.addEventListener('change', (event) => {
        if (!event.target.matches('.return-product')) {
            return;
        }

        const row = event.target.closest('.return-item-row');
        const quantity = row.querySelector('.return-quantity');

        quantity.value = '';

        syncDuplicateOptions();
        recalculateReturn();
    });

    rowsRoot.addEventListener('input', (event) => {
        if (event.target.matches('.return-quantity')) {
            recalculateReturn();
        }
    });

    const money = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function recalculateReturn() {
        const invoice = selectedInvoice();

        let gross = 0;

        rowsRoot.querySelectorAll('.return-item-row').forEach((row) => {
            const select = row.querySelector('.return-product');
            const option = select.selectedOptions[0];

            const quantity = Number(
                row.querySelector('.return-quantity').value || 0
            );

            gross +=
                Math.max(0, quantity) *
                Math.max(0, Number(option?.dataset.price || 0));
        });

        const ratio = invoice && Number(invoice.gross_subtotal) > 0
            ? Math.min(1, gross / Number(invoice.gross_subtotal))
            : 0;

        const dpp = Number(invoice?.taxable_base || 0) * ratio;

        const taxRate = 11;
        const tax = Math.round(dpp * taxRate) / 100;

        document.getElementById('return-subtotal').textContent =
            money.format(gross);

        document.getElementById('return-dpp').textContent =
            money.format(dpp);

        document.getElementById('return-tax-label').textContent =
            `PPN ${taxRate}%`;

        document.getElementById('return-tax').textContent =
            money.format(tax);

        document.getElementById('return-total').textContent =
            money.format(dpp + tax);
    }

    invoiceSelect.addEventListener('change', () => {
        refreshRows();
        recalculateReturn();
    });

    addButton.addEventListener('click', () => {
        const index = rowsRoot.querySelectorAll('.return-item-row').length;

        rowsRoot.appendChild(createRow(index));

        refreshRows();
    });

    if (invoiceSelect.value) {
        refreshRows();
    }

    recalculateReturn();

})();
</script>

@endsection
