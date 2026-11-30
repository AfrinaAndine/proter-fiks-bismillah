@extends('layouts.app', ['title' => $tax->exists ? 'Ubah Pajak' : 'Tambah Pajak'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $tax->exists ? 'Ubah Pajak' : 'Tambah Pajak' }}</h1>
        <p>Tarif pajak akan diterapkan pada barang yang menggunakan pajak ini. Riwayat tarif dan PPN transaksi tetap tersimpan.</p>
    </div>
    <a href="{{ route('taxes.index') }}">Kembali</a>
</div>
<form class="panel form" method="post" action="{{ $tax->exists ? route('taxes.update', $tax) : route('taxes.store') }}">
    @csrf
    @if($tax->exists)
        @method('PUT')
        <label>Kode Pajak
            <input name="code" value="{{ old('code', $tax->code) }}" required maxlength="50" pattern="[A-Za-z0-9._\-]+">
        </label>
    @else
        <label>Kode Pajak
            <input name="code" value="{{ old('code') }}" required maxlength="50" pattern="[A-Za-z0-9._\-]+" placeholder="Contoh: PPN-12">
            <small>Gunakan kode unik tanpa spasi.</small>
        </label>
    @endif
    <label>Nama Pajak
        <input name="name" value="{{ old('name', $tax->name) }}" required maxlength="255" placeholder="Contoh: PPN 12%">
        @error('name')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Tarif (%)
        <input type="number" name="rate" min="0" max="100" step="0.01" value="{{ old('rate', $tax->rate ?? 11) }}" required>
        <small>Masukkan 0 untuk Non-PPN atau persentase tarif yang berlaku, misalnya 1.1, 11, atau 12.</small>
        @error('rate')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Keterangan (Opsional)
        <textarea name="description" rows="3" maxlength="1000">{{ old('description', $tax->description) }}</textarea>
    </label>
    <label class="checkbox-label">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tax->is_active ?? true))>
        Aktif
    </label>
    <button>Simpan</button>
</form>
@endsection
