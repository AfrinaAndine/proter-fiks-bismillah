
@extends('layouts.app', ['title' => 'Master COA'])

@section('content')

<style>
    /* =========================================
       MASTER COA - TABEL
    ========================================= */

    #accounts-page .accounts-table {
        width: 100%;
        border-collapse: collapse;
    }

    /* Semua judul kolom rata tengah */
    #accounts-page .accounts-table thead th {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    /* Posisi vertikal seluruh data */
    #accounts-page .accounts-table tbody td {
        vertical-align: middle !important;
    }

    /* Data kode rata tengah */
    #accounts-page .accounts-table tbody td:nth-child(1) {
        text-align: center !important;
        white-space: nowrap;
    }

    /* Data saldo normal rata tengah */
    #accounts-page .accounts-table tbody td:nth-child(4) {
        text-align: center !important;
    }

    /* Judul dan data aksi rata tengah */
    #accounts-page .accounts-table thead th:last-child,
    #accounts-page .accounts-table tbody td:last-child {
        text-align: center !important;
    }

    /* Tombol Ubah */
    #accounts-page .account-action-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
    }

    #accounts-page .account-action-button {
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

    /* Baris kosong */
    #accounts-page .accounts-empty-row {
        text-align: center !important;
        padding: 24px;
    }

    /* =========================================
       PAGINATION - PERBAIKAN IKON PANAH
    ========================================= */

    #accounts-page .accounts-pagination svg {
        width: 16px !important;
        height: 16px !important;
        max-width: 16px !important;
        max-height: 16px !important;
        display: inline-block !important;
        vertical-align: middle;
    }

    #accounts-page .accounts-pagination a,
    #accounts-page .accounts-pagination span {
        vertical-align: middle;
    }
</style>

<div id="accounts-page">

    {{-- TOOLBAR --}}
    <div class="toolbar">

        <div>
            <h1>Chart of Accounts</h1>

            <p>
                Daftar akun yang dikelola Owner. Status akun tetap perlu
                ditinjau sebelum digunakan untuk pemetaan jurnal.
            </p>
        </div>

        <a
            class="button"
            href="{{ route('accounts.create') }}"
        >
            Tambah Akun
        </a>

    </div>

    {{-- TABEL MASTER COA --}}
    <section class="panel">

        <div class="table-responsive">

            <table class="accounts-table">

                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Akun</th>
                        <th>Kategori</th>
                        <th>Saldo Normal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($accounts as $account)

                        <tr>

                            {{-- KODE --}}
                            <td>
                                {{ $account->code }}
                            </td>

                            {{-- NAMA AKUN --}}
                            <td>
                                {{ $account->name }}
                            </td>

                            {{-- KATEGORI --}}
                            <td>
                                {{ $account->category }}
                            </td>

                            {{-- SALDO NORMAL --}}
                            <td>
                                {{ ucfirst($account->normal_balance) }}
                            </td>

                            {{-- STATUS --}}
                            <td>
                                <span class="badge">
                                    {{ $account->status ?? 'draft' }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td>
                                <div class="account-action-wrapper">

                                    <a
                                        class="button button-outline account-action-button"
                                        href="{{ route('accounts.edit', $account) }}"
                                    >
                                        Ubah
                                    </a>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="accounts-empty-row">
                                Belum ada akun. Tambahkan COA sesuai daftar
                                perusahaan yang telah disetujui.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="accounts-pagination">
            {{ $accounts->links() }}
        </div>

    </section>

</div>

@endsection
