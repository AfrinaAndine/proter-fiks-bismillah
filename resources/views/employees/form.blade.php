
@extends('layouts.app', [
    'title' => $employee->exists ? 'Ubah Karyawan' : 'Tambah Karyawan'
])

@section('content')

<style>
    /* =========================================
       HALAMAN FORM KARYAWAN
    ========================================= */

    #employee-form-page {
        width: 100%;
    }

    /* Bagian judul dan tombol kembali */
    #employee-form-page .employee-heading {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-direction: row !important;
        gap: 20px;
        width: 100%;
        margin-bottom: 24px;
    }

    #employee-form-page .employee-heading-content {
        min-width: 0;
    }

    #employee-form-page .employee-heading-content h1 {
        margin-top: 0;
        margin-bottom: 8px;
    }

    #employee-form-page .employee-heading-content p {
        margin-bottom: 0;
    }

    /* Tombol kembali */
    #employee-form-page .employee-back-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: auto !important;
        white-space: nowrap;
        text-decoration: none;
    }

    /* Form dua kolom */
    #employee-form .employee-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 32px;
        align-items: start;
    }

    #employee-form .employee-form-grid > label {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
        margin: 0;
    }

    #employee-form .employee-form-grid input,
    #employee-form .employee-form-grid select {
        width: 100%;
        box-sizing: border-box;
        margin: 0 !important;
    }

    /* Tombol simpan */
    #employee-form .employee-form-actions {
        margin-top: 28px;
    }

    /* Responsif */
    @media (max-width: 768px) {
        #employee-form .employee-form-grid {
            grid-template-columns: 1fr;
        }

        #employee-form-page .employee-heading {
            align-items: flex-start !important;
        }
    }

    @media (max-width: 480px) {
        #employee-form-page .employee-heading {
            flex-direction: column !important;
        }
    }
</style>

<div id="employee-form-page">

    {{-- JUDUL DAN TOMBOL KEMBALI --}}
    <div class="employee-heading">

        <div class="employee-heading-content">

            <h1>
                {{ $employee->exists ? 'Ubah Karyawan' : 'Tambah Karyawan' }}
            </h1>

            <p>
                Kode karyawan dibuat otomatis dan tidak dapat diubah setelah dibuat.
            </p>

        </div>

        <a
            href="{{ route('employees.index') }}"
            class="button employee-back-button"
        >
            Kembali
        </a>

    </div>

    {{-- FORM KARYAWAN --}}
    <form
        id="employee-form"
        class="panel form"
        method="post"
        action="{{ $employee->exists
            ? route('employees.update', $employee)
            : route('employees.store') }}"
    >

        @csrf

        @if($employee->exists)
            @method('PUT')
        @endif

        <div class="employee-form-grid">

            {{-- KODE KARYAWAN --}}
            @if($employee->exists)
                <label>
                    Kode Karyawan

                    <input
                        type="text"
                        value="{{ $employee->employee_code }}"
                        readonly
                        aria-readonly="true"
                    >
                </label>
            @endif

            {{-- NAMA KARYAWAN --}}
            <label>
                Nama Karyawan

                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $employee->name) }}"
                    required
                >
            </label>

            {{-- EMAIL PERUSAHAAN --}}
            <label>
                Email Perusahaan

                <input
                    type="email"
                    name="company_email"
                    value="{{ old('company_email', $employee->company_email) }}"
                    required
                >
            </label>

            {{-- NOMOR KONTAK --}}
            <label>
                Nomor Kontak

                <input
                    type="text"
                    name="phone_number"
                    value="{{ old('phone_number', $employee->phone_number) }}"
                >
            </label>

            {{-- ROLE --}}
            <label>
                Role

                <select name="role_id" required>
                    @foreach($roles as $role)
                        <option
                            value="{{ $role->id }}"
                            @selected(old('role_id', $employee->role_id) == $role->id)
                        >
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            {{-- STATUS KHUSUS UBAH KARYAWAN --}}
            @if($employee->exists)
                <label>
                    Status

                    <select name="is_active">
                        <option
                            value="1"
                            @selected(old('is_active', $employee->is_active) == 1)
                        >
                            Aktif
                        </option>

                        <option
                            value="0"
                            @selected(old('is_active', $employee->is_active) == 0)
                        >
                            Nonaktif
                        </option>
                    </select>
                </label>
            @endif

        </div>

        {{-- TOMBOL SIMPAN --}}
        <div class="employee-form-actions">

            <button type="submit">
                Simpan
            </button>

        </div>

    </form>

</div>

@endsection
