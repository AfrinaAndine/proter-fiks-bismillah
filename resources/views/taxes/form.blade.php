
@extends('layouts.app', ['title' => $tax->exists ? 'Ubah Pajak' : 'Tambah Pajak'])

@section('content')

<style>
    /* ========================================
       FORM MASTER DATA PAJAK
    ======================================== */

    #tax-form-page .tax-form {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 24px;
        align-items: start;
    }

    #tax-form-page .tax-form label {
        display: flex;
        flex-direction: column;
        width: 100%;
        margin: 0;
    }

    #tax-form-page .tax-form input,
    #tax-form-page .tax-form select,
    #tax-form-page .tax-form textarea {
        width: 100%;
        box-sizing: border-box;
    }

    #tax-form-page .tax-form textarea {
        min-height: 110px;
        resize: vertical;
    }

    /* Keterangan sejajar dengan Tarif */
    #tax-form-page .description-field {
        grid-column: 2;
        grid-row: 2;
    }

    #tax-form-page .rate-field {
        grid-column: 1;
        grid-row: 2;
    }

    /* Pesan bantuan */
    #tax-form-page .tax-form small {
        margin-top: 6px;
    }

    /* Tombol form */
    #tax-form-page .tax-form-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 4px;
    }

    #tax-form-page .tax-form-actions button,
    #tax-form-page .tax-form-actions a {
        min-width: 110px;
        height: 40px;
        padding: 0 16px;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        font-size: 13px;
        margin: 0;
        box-sizing: border-box;
    }

    /* Tombol kembali */
    #tax-form-page .back-button {
        text-decoration: none;
    }

    @media (max-width: 768px) {
        #tax-form-page .tax-form {
            grid-template-columns: 1fr;
        }

        #tax-form-page .description-field,
        #tax-form-page .rate-field {
            grid-column: 1;
            grid-row: auto;
        }

        #tax-form-page .tax-form-actions {
            grid-column: 1;
        }
    }
</style>

<div id="tax-form-page">

    {{-- HEADER --}}
    <div class="toolbar">
        <div>
            <h1>{{ $tax->exists ? 'Ubah Pajak' : 'Tambah Pajak' }}</h1>

            <p>
                Tarif pajak akan diterapkan pada barang yang menggunakan
                pajak ini. Riwayat tarif dan PPN transaksi tetap tersimpan.
            </p>
        </div>

        <a href="{{ route('taxes.index') }}" class="button button-outline back-button">
            Kembali
        </a>
    </div>

    {{-- FORM PAJAK --}}
    <form
        class="panel tax-form"
        method="POST"
        action="{{ $tax->exists ? route('taxes.update', $tax) : route('taxes.store') }}"
    >

        @csrf

        @if($tax->exists)
            @method('PUT')
        @endif

        {{-- KODE PAJAK --}}
        <label>
            Kode Pajak

            <input
                type="text"
                name="code"
                value="{{ old('code', $tax->code) }}"
                required
                maxlength="50"
                pattern="[A-Za-z0-9._\-]+"
                placeholder="Contoh: PPN-12"
            >

            @unless($tax->exists)
                <small>Gunakan kode unik tanpa spasi.</small>
            @endunless

            @error('code')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- NAMA PAJAK --}}
        <label>
            Nama Pajak

            <input
                type="text"
                name="name"
                value="{{ old('name', $tax->name) }}"
                required
                maxlength="255"
                placeholder="Contoh: PPN 12%"
            >

            @error('name')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- TARIF PAJAK --}}
        <label class="rate-field">
            Tarif (%)

            <input
                type="number"
                name="rate"
                min="0"
                max="100"
                step="0.01"
                value="{{ old('rate', $tax->rate ?? 11) }}"
                required
            >

            <small>
                Masukkan 0 untuk Non-PPN atau persentase tarif yang berlaku,
                misalnya 1.1, 11, atau 12.
            </small>

            @error('rate')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- KETERANGAN --}}
        <label class="description-field">
            Keterangan (Opsional)

            <textarea
                name="description"
                rows="4"
                maxlength="1000"
                placeholder="Masukkan keterangan pajak"
            >{{ old('description', $tax->description) }}</textarea>

            @error('description')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- PERTAHANKAN STATUS TANPA CHECKBOX --}}
        <input
            type="hidden"
            name="is_active"
            value="{{ old('is_active', $tax->exists ? (int) $tax->is_active : 1) }}"
        >

        {{-- TOMBOL --}}
        <div class="tax-form-actions">

            <button type="submit">
                {{ $tax->exists ? 'Simpan Perubahan' : 'Simpan Pajak' }}
            </button>

        </div>

    </form>

</div>

@endsection
