
@extends('layouts.app', ['title' => 'Master Karyawan'])

@section('content')

<style>
    /* =========================================
       TABEL MASTER KARYAWAN
    ========================================= */

    #employee-table-wrapper table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Semua judul kolom rata tengah */
    #employee-table-wrapper table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    /* Posisi vertikal data */
    #employee-table-wrapper table tbody td {
        vertical-align: middle !important;
    }

    /* Data status rata tengah */
    #employee-table-wrapper table tbody td:nth-child(5) {
        text-align: center !important;
    }

    #employee-table-wrapper table tbody td:nth-child(5) .badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
    }

    /* Kolom aksi rata tengah */
    #employee-table-wrapper table tbody td:last-child {
        text-align: center !important;
    }

    #employee-table-wrapper .employee-action-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
    }

    /* Tombol Ubah */
    #employee-table-wrapper .employee-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: auto;
        min-width: 0;
        padding: 7px 12px;
        font-size: 12px;
        line-height: 1.4;
        white-space: nowrap;
        text-decoration: none;
    }

    #employee-table-wrapper .employee-empty-row {
        text-align: center !important;
        padding: 24px;
    }

</style>

<div id="employee-page">

    <div class="toolbar">

        <div>
            <h1>Master Karyawan</h1>

            <p>
                Role ditentukan Owner sebelum karyawan registrasi.
            </p>
        </div>

        {{-- HANYA TOMBOL TAMBAH KARYAWAN --}}
        <a
            class="button"
            href="{{ route('employees.create') }}"
        >
            Tambah Karyawan
        </a>

    </div>

    <section class="panel">

        <div class="table-responsive" id="employee-table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Akun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($employees as $employee)

                        <tr>

                            <td>
                                {{ $employee->employee_code }}
                            </td>

                            <td>
                                {{ $employee->name }}
                            </td>

                            <td>
                                {{ $employee->company_email }}
                            </td>

                            <td>
                                {{ $employee->role->name }}
                            </td>

                            <td>
                                <span class="badge">
                                    {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td>
                                {{ $employee->user ? $employee->user->username : 'Belum terdaftar' }}
                            </td>

                            <td>
                                <div class="employee-action-wrapper">

                                    <a
                                        class="button button-outline employee-action-button"
                                        href="{{ route('employees.edit', $employee) }}"
                                    >
                                        Ubah
                                    </a>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="employee-empty-row">
                                Belum ada data karyawan.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $employees->links() }}

    </section>

</div>

@endsection
