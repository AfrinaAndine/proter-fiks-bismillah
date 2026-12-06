@extends('layouts.app', ['title' => $taxType->exists ? 'Ubah Jenis Pajak' : 'Tambah Jenis Pajak'])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $taxType->exists ? 'Ubah Jenis Pajak' : 'Tambah Jenis Pajak' }}</h1>
        <p>Tentukan akun debit dan kredit. Kosongkan akun kredit jika pembayaran memakai Kas/Bank (dipilih saat input transaksi).</p>
    </div>
    <a href="{{ route('tax-types.index') }}">Kembali</a>
</div>
<form class="panel form" method="post" action="{{ $taxType->exists ? route('tax-types.update', $taxType) : route('tax-types.store') }}">
    @csrf
    @if($taxType->exists) @method('PUT') @endif
    <label>Kode
        <input name="code" value="{{ old('code', $taxType->code) }}" required maxlength="50" placeholder="Contoh: PPH21-SETOR">
        @error('code')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Nama Jenis Pajak
        <input name="name" value="{{ old('name', $taxType->name) }}" required maxlength="255" placeholder="Contoh: PPh 21 - Setor">
        @error('name')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Kelompok Pajak
        <input name="tax_group" value="{{ old('tax_group', $taxType->tax_group) }}" required maxlength="50" placeholder="Contoh: PPh 21, PPh 23, PPh 25, PPh 29, PBB, PKB, PPN">
        @error('tax_group')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Pola Jurnal
        <select name="journal_pattern" id="journal-pattern" required>
            @foreach($patterns as $value => $label)
                <option value="{{ $value }}" @selected(old('journal_pattern', $taxType->journal_pattern) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('journal_pattern')<small class="error">{{ $message }}</small>@enderror
    </label>
    <div id="simple-accounts">
        <label>Akun Debit
            <select name="debit_account_code">
                <option value="">Pilih akun</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->code }}" @selected((string) old('debit_account_code', $taxType->debit_account_code) === (string) $account->code)>{{ $account->code }} — {{ $account->name }}</option>
                @endforeach
            </select>
            @error('debit_account_code')<small class="error">{{ $message }}</small>@enderror
        </label>
        <label>Akun Kredit
            <select name="credit_account_code">
                <option value="">Kas/Bank (dipilih saat input transaksi)</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->code }}" @selected((string) old('credit_account_code', $taxType->credit_account_code) === (string) $account->code)>{{ $account->code }} — {{ $account->name }}</option>
                @endforeach
            </select>
            @error('credit_account_code')<small class="error">{{ $message }}</small>@enderror
        </label>
    </div>
    <label>Keterangan
        <textarea name="description" rows="3" maxlength="2000">{{ old('description', $taxType->description) }}</textarea>
    </label>
    <label class="checkbox-label"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $taxType->is_active))> Aktif</label>
    <button type="submit">Simpan</button>
</form>
<script>
(() => {
    const pattern = document.getElementById('journal-pattern');
    const box = document.getElementById('simple-accounts');
    const refresh = () => { box.hidden = pattern.value !== 'simple'; };
    pattern.addEventListener('change', refresh); refresh();
})();
</script>
@endsection
