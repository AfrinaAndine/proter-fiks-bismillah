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

    /* Kolom wajib & kolom bermasalah */
    #supplier-form-page .required-mark {
        color: #dc3545;
    }

    #supplier-form-page .is-invalid {
        border-color: #dc3545 !important;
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
                Semua kolom bertanda <span class="required-mark">*</span> wajib diisi.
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
        id="supplier-form"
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
                <span>Nama Supplier <span class="required-mark">*</span></span>

                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $supplier->name) }}"
                    required
                    maxlength="255"
                    placeholder="Masukkan nama supplier"
                    data-label="Nama supplier"
                    class="@error('name') is-invalid @enderror"
                >

                @error('name')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- EMAIL PERUSAHAAN --}}
            <label>
                <span>Email Perusahaan <span class="required-mark">*</span></span>

                <input
                    type="email"
                    name="company_email"
                    value="{{ old('company_email', $supplier->company_email) }}"
                    required
                    maxlength="255"
                    placeholder="Contoh: supplier@email.com"
                    data-label="Email perusahaan"
                    class="@error('company_email') is-invalid @enderror"
                >

                @error('company_email')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- NOMOR TELEPON --}}
            <label>
                <span>Nomor Telepon <span class="required-mark">*</span></span>

                <input
                    type="text"
                    name="phone_number"
                    value="{{ old('phone_number', $supplier->phone_number) }}"
                    required
                    inputmode="tel"
                    pattern="\+62[0-9]{10,11}"
                    maxlength="14"
                    title="Diawali +62, 12-13 digit angka tanpa spasi. Contoh: +6281362682157"
                    placeholder="Contoh: +6281362682157"
                    data-label="Nomor telepon"
                    class="@error('phone_number') is-invalid @enderror"
                >

                @error('phone_number')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- ALAMAT --}}
            <label>
                <span>Alamat <span class="required-mark">*</span></span>

                <textarea
                    name="address"
                    rows="4"
                    required
                    placeholder="Masukkan alamat lengkap supplier"
                    data-label="Alamat"
                    class="@error('address') is-invalid @enderror"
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

<script>
    (function () {
        const form = document.getElementById('supplier-form');
        if (!form) return;

        const fields = form.querySelectorAll('[required]');

        // Nomor telepon: format +62, hanya angka tanpa spasi, maksimal 13 digit.
        // 0813... otomatis diubah menjadi +62813..., 62813... menjadi +62813...
        const phone = form.querySelector('[name="phone_number"]');
        function normalizePhone(value) {
            let digits = value.replace(/[^0-9]/g, '');
            if (digits.startsWith('0')) digits = '62' + digits.slice(1);
            digits = digits.slice(0, 13);
            if (digits === '') return value.trim().startsWith('+') ? '+' : '';
            return (digits.startsWith('62') || value.trim().startsWith('+') ? '+' : '') + digits;
        }
        if (phone) {
            phone.addEventListener('input', function () {
                const cleaned = normalizePhone(phone.value);
                if (phone.value !== cleaned) phone.value = cleaned;
            });
            if (phone.value !== '') phone.value = normalizePhone(phone.value);
        }

        fields.forEach(function (field) {
            field.addEventListener('input', function () {
                field.setCustomValidity('');
                field.classList.remove('is-invalid');
            });
        });

        // Cegah submit kalau ada kolom kosong (termasuk isi spasi saja),
        // lalu arahkan kursor ke kolom kosong pertama.
        form.addEventListener('submit', function (event) {
            let firstInvalid = null;

            if (phone) phone.value = normalizePhone(phone.value);

            fields.forEach(function (field) {
                if (field.value.trim() === '') {
                    field.setCustomValidity((field.dataset.label || 'Kolom ini') + ' wajib diisi.');
                } else if (field.name === 'phone_number' && !/^\+62[0-9]{10,11}$/.test(field.value.trim())) {
                    field.setCustomValidity('Nomor telepon harus diawali +62 dan berisi 12 sampai 13 digit angka tanpa spasi, contoh +6281362682157.');
                } else {
                    field.setCustomValidity('');
                }

                if (!field.checkValidity()) {
                    field.classList.add('is-invalid');
                    if (!firstInvalid) firstInvalid = field;
                }
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
                firstInvalid.reportValidity();
            }
        });

        // Kalau data ditolak server, fokus ke kolom error pertama.
        const serverError = form.querySelector('.is-invalid');
        if (serverError) {
            serverError.scrollIntoView({ block: 'center' });
            serverError.focus();
        }
    })();
</script>

@endsection