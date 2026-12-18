<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /** Daftar satuan barang yang tersedia di sistem. */
    public const UNITS = ['PCS', 'BOX', 'DUS', 'KARTON', 'PACK', 'LUSIN', 'KG', 'GRAM', 'LITER', 'BOTOL', 'SACHET', 'RIM'];

    /** Satuan yang tersedia + satuan yang sudah dipakai barang lama (agar edit barang lama tetap bisa). */
    public static function availableUnits(): array
    {
        $used = \App\Models\Product::query()->whereNotNull('unit')->distinct()->pluck('unit')
            ->map(fn ($unit) => strtoupper(trim((string) $unit)))->filter()->all();

        return array_values(array_unique(array_merge(self::UNITS, $used)));
    }

    public function authorize(): bool
    {
        return $this->user()?->can('products.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tax_rate') && ($this->input('tax_rate') === null || $this->input('tax_rate') === '')) {
            $this->merge(['tax_rate' => 0]);
        }

        // Satuan disimpan huruf besar agar "pcs" dan "PCS" dianggap sama.
        if (is_string($this->input('unit'))) {
            $this->merge(['unit' => strtoupper(trim($this->input('unit')))]);
        }

        // Jumlah stok awal bersifat opsional: kosong dianggap 0.
        if ($this->isMethod('post') && ($this->input('opening_stock_quantity') === null || $this->input('opening_stock_quantity') === '')) {
            $this->merge(['opening_stock_quantity' => 0]);
        }
    }

    public function rules(): array
    {
        $rules = [
            // Nama barang: wajib, maks. 255 karakter, tidak boleh hanya spasi
            // (spasi dibuang otomatis oleh Laravel), dan tidak boleh duplikat.
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('products', 'name')->ignore($this->route('product')?->code, 'code'),
            ],
            'category' => ['required', Rule::in(['Food', 'Non Food', 'Oreka'])],
            // Satuan: wajib dan dipilih dari satuan yang tersedia di sistem.
            'unit' => ['required', 'string', 'max:255', Rule::in(self::availableUnits())],
            // Harga jual: wajib, bilangan bulat, lebih dari 0.
            'unit_price' => ['required', 'numeric', 'integer', 'gt:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'tax_id' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === 'non_ppn') {
                        return;
                    }
                    $exists = ctype_digit((string) $value)
                        && \App\Models\Tax::query()->whereKey($value)->where('is_active', true)->exists();
                    if (! $exists) {
                        $fail('Pajak yang dipilih tidak tersedia atau nonaktif.');
                    }
                },
            ],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        if ($this->isMethod('post')) {
            $hasOpeningStock = (float) $this->input('opening_stock_quantity', 0) > 0;
            $openingStockDateRules = [Rule::requiredIf($hasOpeningStock), 'nullable', 'date'];
            if ($hasOpeningStock) {
                $openingStockDateRules[] = 'before_or_equal:today';
            }

            // Harga perolehan: opsional; jika stok awal > 0 wajib diisi dan harus > 0.
            $openingUnitCostRules = [Rule::requiredIf($hasOpeningStock), 'nullable', 'numeric', 'integer'];
            $openingUnitCostRules[] = $hasOpeningStock ? 'gt:0' : 'gte:0';

            $rules += [
                // Jumlah stok awal: opsional (kosong = 0), bilangan bulat, >= 0.
                'opening_stock_quantity' => ['required', 'numeric', 'integer', 'gte:0'],
                'opening_stock_date' => $openingStockDateRules,
                'opening_unit_cost' => $openingUnitCostRules,
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'unit_price.required' => 'Harga jual satuan harus diisi.',
            'unit_price.numeric' => 'Harga jual satuan harus berupa angka.',
            'unit_price.integer' => 'Harga jual satuan harus berupa bilangan bulat.',
            'unit_price.gt' => 'Harga jual satuan harus lebih dari 0.',
            'name.required' => 'Nama barang harus diisi.',
            'name.max' => 'Nama barang maksimal 255 karakter.',
            'name.unique' => 'Nama barang sudah terdaftar.',
            'unit.max' => 'Satuan barang maksimal 255 karakter.',
            'unit.in' => 'Satuan barang harus dipilih dari daftar satuan yang tersedia.',
            'category.required' => 'Kategori barang harus dipilih.',
            'unit.required' => 'Kolom satuan barang harus diisi.',
            'opening_stock_quantity.numeric' => 'Jumlah stok awal harus berupa angka.',
            'opening_stock_quantity.integer' => 'Jumlah stok awal harus berupa bilangan bulat.',
            'opening_stock_quantity.gte' => 'Jumlah stok awal tidak boleh kurang dari 0.',
            'opening_stock_date.date' => 'Tanggal stok awal tidak valid.',
            'opening_unit_cost.numeric' => 'Harga perolehan harus berupa angka.',
            'opening_unit_cost.integer' => 'Harga perolehan harus berupa bilangan bulat.',
            'opening_unit_cost.gt' => 'Harga perolehan harus lebih dari 0 jika jumlah stok awal lebih dari nol.',
            'opening_stock_date.before_or_equal' => 'Tanggal stok awal tidak boleh melebihi tanggal hari ini.',
            'opening_stock_date.required' => 'Tanggal stok awal harus diisi jika ada stok awal.',
            'opening_unit_cost.gte' => 'Harga perolehan harus lebih besar sama dengan 0.',
            'opening_unit_cost.required' => 'Harga perolehan harus diisi jika jumlah stok awal lebih dari nol.',
            'is_taxable.boolean' => 'Status PPN barang harus dipilih antara Kena PPN atau Non-PPN.',
            'category.in' => 'Kategori barang harus dipilih dari Food, Non Food, atau Oreka.',
            'tax_id.required' => 'Pajak harus dipilih.',
            'tax_rate.numeric' => 'Tarif PPN harus berupa angka.',
            'tax_rate.min' => 'Tarif PPN tidak boleh kurang dari 0%.',
            'tax_rate.max' => 'Tarif PPN tidak boleh melebihi 100%.',
        ];
    }
}
