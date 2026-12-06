
@extends('layouts.app', ['title' => $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier'])

@section('content')

<style>
    /* =====================================
       FORM MASTER SUPPLIER
    ===================================== */

    #supplier-form-page .supplier-form {
        display: block;
        padding: 28px;
    }

    #supplier-form-page .supplier-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 24px;
        align-items: start;
    }

    #supplier-form-page .supplier-form-grid > label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        margin: 0;
    }

    #supplier-form-page input,
    #supplier-form-page textarea {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    #supplier-form-page textarea {
        min-height: 110px;
        resize: vertical;
    }

    /* Tombol form */
    #supplier-form-page .supplier-form-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 10px;
    }

    /* Kode supplier readonly */
    #supplier-form-page .readonly-field {
        background: #f3f5f7;
        cursor: not-allowed;
    }

    /* Pesan error */
    #supplier-form-page .error {
        color: #dc3545;
        font-size: 12px;
    }

    /* Header dan tombol kembali */
    #supplier-form-page .supplier-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
    }

    #supplier-form-page .supplier-back-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 22px;
        border-radius: 10px;
        background: #168f8b;
        color: #ffffff;
        text-decoration: none;
        font-weight: 600;
        white-space: nowrap;
        transition: background 0.2s ease;
    }

    #supplier-form-page .supplier-back-button:hover {
        background: #117875;
        color: #ffffff;
        text-decoration: none;
    }

    /* Responsif */
    @media (max-width: 768px) {
        #supplier-form-page .supplier-form-grid {
            grid-template-columns: 1fr;
        }

        #supplier-form-page .supplier-form-actions {
            grid-column: 1;
        }

        #supplier-form-page .supplier-form {
            padding: 18px;
        }

        #supplier-form-page .supplier-toolbar {
            align-items: flex-start;
        }
    }
</style>

<div id="supplier-form-page">

    {{-- HEADER --}}
    <div class="toolbar supplier-toolbar">
        <div>
            <h1>
                {{ $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier' }}
            </h1>

            <p>
                Kode supplier dibuat otomatis dan tidak dapat diubah setelah dibuat.
            </p>
        </div>

        {{-- TOMBOL KEMBALI --}}
        <a
            href="{{ route('suppliers.index') }}"
            class="supplier-back-button"
        >
            Kembali
        </a>
    </div>

    {{-- FORM SUPPLIER --}}
    <form
        class="panel form supplier-form"
        method="POST"
        action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
    >

        @csrf

        @if($supplier->exists)
            @method('PUT')
        @endif

        <div class="supplier-form-grid">

            {{-- KODE SUPPLIER --}}
            @if($supplier->exists)
                <label>
                    Kode Supplier

                    <input
                        type="text"
                        class="readonly-field"
                        value="{{ $supplier->supplier_code }}"
                        readonly
                        aria-readonly="true"
                    >

                    <small>
                        Kode supplier hanya dapat dilihat dan tidak dapat diubah.
                    </small>
                </label>
            @endif

            {{-- NAMA SUPPLIER --}}
            <label>
                Nama Supplier

                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $supplier->name) }}"
                    required
                    maxlength="255"
                    placeholder="Masukkan nama supplier"
                >

                @error('name')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- EMAIL PERUSAHAAN --}}
            <label>
                Email Perusahaan

                <input
                    type="email"
                    name="company_email"
                    value="{{ old('company_email', $supplier->company_email) }}"
                    maxlength="255"
                    placeholder="Contoh: supplier@email.com"
                >

                @error('company_email')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- NOMOR TELEPON --}}
            <label>
                Nomor Telepon

                <input
                    type="text"
                    name="phone_number"
                    value="{{ old('phone_number', $supplier->phone_number) }}"
                    maxlength="30"
                    placeholder="Masukkan nomor telepon supplier"
                >

                @error('phone_number')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- ALAMAT --}}
            <label>
                Alamat

                <textarea
                    name="address"
                    rows="4"
                    placeholder="Masukkan alamat lengkap supplier"
                >{{ old('address', $supplier->address) }}</textarea>

                @error('address')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- TOMBOL SIMPAN --}}
            <div class="supplier-form-actions">
                <button type="submit" class="button">
                    {{ $supplier->exists ? 'Simpan Perubahan' : 'Simpan Supplier' }}
                </button>
            </div>

        </div>

    </form>

</div>

@endsection
