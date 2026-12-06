<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaxTypeRequest;
use App\Models\ChartOfAccount;
use App\Models\TaxType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Master Data Jenis Pajak, dikelola Kepala Admin (CRU: tanpa hapus, gunakan nonaktifkan). */
class TaxTypeController extends Controller
{
    public function index(): View
    {
        return view('tax-types.index', [
            'taxTypes' => TaxType::query()->with('debitAccount', 'creditAccount')->withCount('transactions')
                ->orderBy('tax_group')->orderBy('code')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return $this->form(new TaxType(['journal_pattern' => TaxType::PATTERN_SIMPLE, 'is_active' => true]));
    }

    public function store(StoreTaxTypeRequest $request): RedirectResponse
    {
        TaxType::query()->create($request->validated());

        return redirect()->route('tax-types.index')->with('status', 'Jenis pajak berhasil ditambahkan.');
    }

    public function edit(TaxType $taxType): View
    {
        return $this->form($taxType);
    }

    public function update(StoreTaxTypeRequest $request, TaxType $taxType): RedirectResponse
    {
        $taxType->update($request->validated());

        return redirect()->route('tax-types.index')->with('status', 'Jenis pajak diperbarui. Transaksi lama tetap memakai akun yang tersimpan saat diinput.');
    }

    public function toggleActive(TaxType $taxType): RedirectResponse
    {
        $taxType->update(['is_active' => ! $taxType->is_active]);

        return redirect()->route('tax-types.index')->with('status', $taxType->is_active ? 'Jenis pajak diaktifkan.' : 'Jenis pajak dinonaktifkan.');
    }

    private function form(TaxType $taxType): View
    {
        return view('tax-types.form', [
            'taxType' => $taxType,
            'accounts' => ChartOfAccount::query()->where('status', 'active')->orderBy('code')->get(),
            'patterns' => TaxType::PATTERNS,
        ]);
    }
}
