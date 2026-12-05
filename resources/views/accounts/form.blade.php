
@extends('layouts.app', [
    'title' => $account->exists ? 'Ubah Akun' : 'Tambah Akun'
])

@section('content')

<style>
    /* =========================================
       FORM MASTER COA
    ========================================= */

    #account-form-page {
        width: 100%;
    }

    /* JUDUL DAN TOMBOL KEMBALI */
    #account-form-page .account-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    #account-form-page .account-heading-content {
        min-width: 0;
    }

    #account-form-page .account-heading-content h1 {
        margin-top: 0;
        margin-bottom: 8px;
    }

    #account-form-page .account-heading-content p {
        margin-bottom: 0;
    }

    #account-form-page .account-back-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: auto;
        white-space: nowrap;
        text-decoration: none;
    }

    /* GRID UTAMA */
    #account-form .account-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 28px;
        align-items: start;
    }

    #account-form .account-form-grid > label {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        margin: 0;
    }

    #account-form .account-form-grid input,
    #account-form .account-form-grid select,
    #account-form .account-form-grid textarea {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        margin: 0 !important;
    }

    /* KETERANGAN KODE AKUN */
    #account-form .account-code-description {
        line-height: 1.6;
        font-size: 12px;
        color: #718096;
    }

    /* =========================================
       BAGIAN BAWAH FORM
    ========================================= */

    #account-form .account-bottom-grid {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px;
        align-items: stretch;
    }

    /* KOLOM KIRI */
    #account-form .account-left-fields {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: stretch;
        gap: 22px;
        min-width: 0;
    }

    #account-form .account-left-fields > label {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        margin: 0;
    }

    /* KOLOM KANAN */
    #account-form .account-description-field {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        margin: 0;
    }

    #account-form .account-description-field textarea {
        height: 170px;
        min-height: 170px;
        resize: vertical;
    }

    /* TOMBOL SIMPAN */
    #account-form .account-form-actions {
        margin-top: 26px;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        #account-form .account-form-grid,
        #account-form .account-bottom-grid {
            grid-template-columns: 1fr;
        }

        #account-form .account-description-field textarea {
            height: 130px;
            min-height: 130px;
        }

        #account-form-page .account-heading {
            align-items: flex-start;
        }
    }

    @media (max-width: 480px) {
        #account-form-page .account-heading {
            flex-direction: column;
        }
    }
</style>

<div id="account-form-page">

    {{-- JUDUL DAN TOMBOL KEMBALI --}}
    <div class="account-heading">

        <div class="account-heading-content">
            <h1>
                {{ $account->exists ? 'Ubah Akun' : 'Tambah Akun' }}
            </h1>

            <p>
                Kode akun mengikuti COA perusahaan dan harus sesuai dokumen yang disetujui.
            </p>
        </div>

        <a
            href="{{ route('accounts.index') }}"
            class="button account-back-button"
        >
            Kembali
        </a>

    </div>

    {{-- FORM AKUN --}}
    <form
        id="account-form"
        class="panel form"
        method="post"
        action="{{ $account->exists
            ? route('accounts.update', $account)
            : route('accounts.store') }}"
    >

        @csrf

        @if($account->exists)
            @method('PUT')
        @endif

        <div class="account-form-grid">

            {{-- KODE AKUN --}}
            <label>
                Kode Akun

                <input
                    type="text"
                    name="code"
                    value="{{ old('code', $account->code) }}"
                    required
                    maxlength="30"
                    autocomplete="off"
                >

                <small class="account-code-description">
                    Kode COA dapat diubah oleh Owner. Jika sudah digunakan,
                    referensi pada jurnal dan beban operasional ikut diperbarui
                    otomatis. Identitas internal COA tetap sehingga konfigurasi
                    jurnal tidak terputus. Pastikan kode baru sesuai struktur
                    COA perusahaan dan belum digunakan.
                </small>

                @error('code')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- NAMA AKUN --}}
            <label>
                Nama Akun

                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $account->name) }}"
                    required
                    maxlength="255"
                >

                @error('name')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- KATEGORI --}}
            <label>
                Kategori

                <input
                    type="text"
                    name="category"
                    value="{{ old('category', $account->category) }}"
                    required
                    maxlength="100"
                    placeholder="Contoh: Aset, Kewajiban, Ekuitas, Pendapatan, Beban"
                >

                @error('category')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- SALDO NORMAL --}}
            <label>
                Saldo Normal

                <select name="normal_balance" required>
                    <option
                        value="debit"
                        @selected(old('normal_balance', $account->normal_balance) === 'debit')
                    >
                        Debit
                    </option>

                    <option
                        value="credit"
                        @selected(old('normal_balance', $account->normal_balance) === 'credit')
                    >
                        Kredit
                    </option>
                </select>

                @error('normal_balance')
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>

            {{-- BAGIAN BAWAH --}}
            <div class="account-bottom-grid">

                {{-- KOLOM KIRI --}}
                <div class="account-left-fields">

                    {{-- KELOMPOK AKUN --}}
                    <label>
                        Kelompok Akun (Opsional)

                        <input
                            type="text"
                            name="account_group"
                            value="{{ old('account_group', $account->account_group) }}"
                            maxlength="100"
                        >

                        @error('account_group')
                            <small class="error">{{ $message }}</small>
                        @enderror
                    </label>

                    {{-- STATUS --}}
                    <label>
                        Status

                        <select name="status" required>
                            <option
                                value="draft"
                                @selected(old('status', $account->status ?? 'draft') === 'draft')
                            >
                                Draft
                            </option>

                            <option
                                value="active"
                                @selected(old('status', $account->status) === 'active')
                            >
                                Aktif
                            </option>

                            <option
                                value="inactive"
                                @selected(old('status', $account->status) === 'inactive')
                            >
                                Nonaktif
                            </option>
                        </select>

                        @error('status')
                            <small class="error">{{ $message }}</small>
                        @enderror
                    </label>

                </div>

                {{-- KOLOM KANAN --}}
                <label class="account-description-field">

                    Keterangan Penggunaan

                    <textarea
                        name="usage_description"
                        rows="5"
                    >{{ old('usage_description', $account->usage_description) }}</textarea>

                    @error('usage_description')
                        <small class="error">{{ $message }}</small>
                    @enderror

                </label>

            </div>

        </div>

        {{-- TOMBOL SIMPAN --}}
        <div class="account-form-actions">
            <button type="submit">
                Simpan
            </button>
        </div>

    </form>

</div>

@endsection
