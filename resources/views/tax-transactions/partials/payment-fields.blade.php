<label>Dibayar dari
    <select name="settlement" required>
        @foreach($settlements as $value => $label)
            <option value="{{ $value }}" @selected(old('settlement', 'bank') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <small class="muted">{{ $hint }}</small>
    @error('settlement')<small class="error">{{ $message }}</small>@enderror
</label>
<label>No. Bukti / NTPN
    <input name="reference_number" maxlength="100" value="{{ old('reference_number') }}" placeholder="Opsional">
    @error('reference_number')<small class="error">{{ $message }}</small>@enderror
</label>
<label>Keterangan
    <textarea name="description" rows="3" maxlength="2000" placeholder="Opsional">{{ old('description') }}</textarea>
    @error('description')<small class="error">{{ $message }}</small>@enderror
</label>
