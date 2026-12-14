
@extends('layouts.app', ['title' => 'Input Beban Operasional'])

@section('content')

<style>
    .expense-toolbar {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 20px;
        width: 100%;
        margin-bottom: 22px;
    }

    .expense-toolbar > div {
        flex: 1;
        min-width: 0;
    }

    .expense-toolbar .button {
        margin-left: auto !important;
        flex-shrink: 0;
        background: #168b8b !important;
        color: #fff !important;
        border: 1px solid #168b8b !important;
        text-decoration: none;
    }

    .expense-form {
        width: 100%;
        box-sizing: border-box;
    }

    .expense-form .expense-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 24px;
        align-items: start;
    }

    .expense-form .expense-grid > label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        width: 100%;
        margin: 0;
        color: #344054;
    }

    .expense-form input,
    .expense-form select,
    .expense-form textarea {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        font: inherit;
    }

    .expense-form input,
    .expense-form select {
        height: 52px;
    }

    .expense-form textarea {
        min-height: 110px;
        resize: vertical;
    }

    .expense-form .muted,
    .expense-form label small {
        color: #8490a1;
        font-size: 13px;
        line-height: 1.5;
        font-weight: 400;
    }

    .expense-form .expense-note {
        grid-column: 1 / -1;
        margin: 0;
    }

    .expense-form .expense-actions {
        margin-top: 22px;
    }

    @media (max-width: 768px) {
        .expense-toolbar {
            align-items: flex-start !important;
        }

        .expense-form .expense-grid {
            grid-template-columns: 1fr;
        }

        .expense-form .expense-note {
            grid-column: auto;
        }
    }
</style>

<div class="toolbar expense-toolbar">
    <div>
        <h1>Input Beban Operasional</h1>
        <p>Pilih jenis beban. Beban akan dicatat ke jurnal umum setelah diverifikasi Owner.</p>
    </div>

    <a class="button" href="{{ route('expenses.index') }}">Kembali</a>
</div>

<form
    class="panel form expense-form"
    method="post"
    action="{{ route('expenses.store') }}"
    id="expense-form"
>
    @csrf

    <div class="expense-grid">

        <label>
            Jenis Beban

            <select name="expense_type" required>
                <option value="">Pilih jenis beban</option>

                @foreach($expenseTypes as $type)
                    <option
                        value="{{ $type->code }}"
                        @selected(old('expense_type') === (string) $type->code)
                    >
                        {{ $type->code }} — {{ $type->name }}
                    </option>
                @endforeach
            </select>

            @error('expense_type')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>
            Tanggal

            <input
                type="date"
                lang="id"
                name="transaction_date"
                value="{{ old('transaction_date') }}"
                max="{{ now()->toDateString() }}"
                required
            >

            <small>Format tanggal: DD/MM/YYYY.</small>

            @error('transaction_date')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>
            Total Beban (Rp)

            <input
                type="text"
                name="total"
                id="expense-total"
                value="{{ old('total') }}"
                placeholder="Contoh: 1.500.000,50"
                inputmode="decimal"
                autocomplete="off"
                required
            >

            <small>Gunakan titik untuk pemisah ribuan dan koma untuk angka desimal.</small>

            @error('total')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>
            Keterangan

            <textarea
                name="description"
                rows="3"
                maxlength="2000"
                placeholder="Tambahkan keterangan transaksi (opsional)"
            >{{ old('description') }}</textarea>

            @error('description')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <p class="muted expense-note">
            Akun debit diambil langsung dari Master COA yang dipilih.
            Akun kredit ditentukan oleh konfigurasi jurnal VOGILE.
        </p>

    </div>

    <div class="expense-actions">
        <button type="submit">Simpan Beban untuk Verifikasi</button>
    </div>
</form>

<script>
(() => {
    const form = document.getElementById('expense-form');
    const totalInput = document.getElementById('expense-total');

    if (!form || !totalInput) return;

    function parseMoney(value) {
        let text = String(value ?? '')
            .trim()
            .replace(/\s/g, '')
            .replace(/Rp/gi, '');

        if (!text) return NaN;

        // Format Indonesia: 1.500.000,50
        if (text.includes(',')) {
            text = text.replace(/\./g, '').replace(',', '.');
        }

        const amount = Number(text);

        return Number.isFinite(amount) ? amount : NaN;
    }

    function formatMoney(value) {
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }).format(value);
    }

    totalInput.addEventListener('focusout', () => {
        const amount = parseMoney(totalInput.value);

        if (Number.isFinite(amount)) {
            totalInput.value = formatMoney(amount);
        }
    });

    form.addEventListener('submit', (event) => {
        const amount = parseMoney(totalInput.value);

        if (!Number.isFinite(amount) || amount <= 0) {
            event.preventDefault();
            alert('Total beban harus diisi dengan nominal lebih dari 0.');
            totalInput.focus();
            return;
        }

        // Mengirim angka desimal standar ke backend.
        totalInput.value = amount.toFixed(2);
    });
})();
</script>

@endsection
