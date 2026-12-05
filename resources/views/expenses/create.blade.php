@extends('layouts.app', ['title' => 'Input Beban Operasional'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Input Beban Operasional</h1>
        <p>Pilih jenis beban. Setelah disimpan, transaksi langsung tercatat pada jurnal umum tanpa verifikasi.</p>
    </div>
    <a href="{{ route('expenses.index') }}">Kembali</a>
</div>
<form class="panel form" method="post" action="{{ route('expenses.store') }}">
    @csrf
    <label>Jenis Beban
        <select name="expense_type" required>
            <option value="">Pilih jenis beban</option>
            @foreach($expenseTypes as $type)
                <option value="{{ $type->code }}" @selected(old('expense_type') === (string) $type->code)>{{ $type->code }} — {{ $type->name }}</option>
            @endforeach
        </select>
        @error('expense_type')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Tanggal
        <input type="date" lang="id" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
        @error('transaction_date')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Total Beban
        <input type="number" name="total" min="0.01" step="0.01" value="{{ old('total') }}" required>
        @error('total')<small class="error">{{ $message }}</small>@enderror
    </label>
    <label>Keterangan
        <textarea name="description" rows="3" maxlength="2000" placeholder="Tambahkan keterangan transaksi (opsional)">{{ old('description') }}</textarea>
        @error('description')<small class="error">{{ $message }}</small>@enderror
    </label>
    <p class="muted">Akun debit diambil langsung dari Master COA yang dipilih. Akun kredit ditentukan oleh konfigurasi jurnal VOGILE.</p>
    <button type="submit">Simpan Beban dan Catat Jurnal</button>
</form>
@endsection