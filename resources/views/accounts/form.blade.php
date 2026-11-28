@extends('layouts.app', ['title' => $account->exists ? 'Ubah Akun' : 'Tambah Akun'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $account->exists ? 'Ubah Akun' : 'Tambah Akun' }}</h1>
        <p>Kode akun mengikuti COA perusahaan dan harus sesuai dokumen yang disetujui.</p>
    </div>
    <a href="{{ route('accounts.index') }}">Kembali</a>
</div>
<form class="panel form" method="post" action="{{ $account->exists ? route('accounts.update', $account) : route('accounts.store') }}">
    @csrf
    @if($account->exists)
        @method('PUT')
    @endif
    <label>Kode Akun
        <input name="code" value="{{ old('code', $account->code) }}" required maxlength="30" autocomplete="off">
        <small>Kode COA dapat diubah oleh Owner. Jika sudah digunakan, referensi pada jurnal dan beban operasional ikut diperbarui otomatis. Identitas internal COA tetap sehingga konfigurasi jurnal tidak terputus. Pastikan kode baru sesuai struktur COA perusahaan dan belum digunakan.</small>
        @error('code')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Nama Akun<input name="name" value="{{ old('name', $account->name) }}" required maxlength="255"></label>
    <label>Kategori<input name="category" value="{{ old('category', $account->category) }}" required maxlength="100" placeholder="Contoh: Aset, Kewajiban, Ekuitas, Pendapatan, Beban"></label>
    <label>Saldo Normal
        <select name="normal_balance" required>
            <option value="debit" @selected(old('normal_balance', $account->normal_balance) === 'debit')>Debit</option>
            <option value="credit" @selected(old('normal_balance', $account->normal_balance) === 'credit')>Kredit</option>
        </select>
    </label>
    <label>Kelompok Akun (opsional)<input name="account_group" value="{{ old('account_group', $account->account_group) }}" maxlength="100"></label>
    <label>Keterangan Penggunaan<textarea name="usage_description" rows="3">{{ old('usage_description', $account->usage_description) }}</textarea></label>
    <label>Status
        <select name="status" required>
            <option value="draft" @selected(old('status', $account->status ?? 'draft') === 'draft')>Draft</option>
            <option value="active" @selected(old('status', $account->status) === 'active')>Aktif</option>
            <option value="inactive" @selected(old('status', $account->status) === 'inactive')>Nonaktif</option>
        </select>
    </label>
    <button>Simpan</button>
</form>
@endsection
