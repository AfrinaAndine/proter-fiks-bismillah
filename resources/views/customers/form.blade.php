
@extends('layouts.app', ['title' => $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan'])

@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan' }}</h1>
        <p>Kode pelanggan dibuat otomatis dan tidak dapat diubah setelah dibuat.</p>
    </div>

    <a class="button" href="{{ route('customers.index') }}">
        Kembali
    </a>
</div>

<form class="panel form customer-form"
      method="post"
      action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">

    @csrf

    @if($customer->exists)
        @method('PUT')
    @endif

    <div class="form-grid">
        @if($customer->exists)
            <label>
                Kode Pelanggan
                <input type="text"
                       value="{{ $customer->id }}"
                       readonly
                       aria-readonly="true">
            </label>
        @endif

        <label>
            Nama Pelanggan
            <input type="text"
                   name="name"
                   value="{{ old('name', $customer->name) }}"
                   required
                   maxlength="255">

            @error('name')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>
            Alamat Pelanggan
            <textarea name="address"
                      rows="2"
                      maxlength="1000"
                      placeholder="Alamat untuk dicantumkan pada faktur">{{ old('address', $customer->address) }}</textarea>

            @error('address')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>
    </div>

    <div class="form-actions">
        <button type="submit">Simpan</button>
    </div>
</form>

<style>
    .customer-form .form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start;
    }

    .customer-form .form-grid label {
        min-width: 0;
        width: 100%;
    }

    .customer-form .form-grid input,
    .customer-form .form-grid textarea {
        width: 100%;
        height: 56px;
        min-height: 56px;
        box-sizing: border-box;
        font: inherit;
    }

    .customer-form .form-grid textarea {
        resize: vertical;
        padding-top: 15px;
    }

    @media (max-width: 768px) {
        .customer-form .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection
