<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaxRequest;
use App\Models\Tax;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function index(): View
    {
        $taxes = Tax::query()->withCount(['products', 'purchaseDetails', 'purchaseReturnDetails'])->orderBy('rate')->orderBy('name')->paginate(20);

        return view('taxes.index', compact('taxes'));
    }

    public function create(): View
    {
        return view('taxes.form', ['tax' => new Tax(['rate' => 11, 'is_active' => true])]);
    }

    public function store(StoreTaxRequest $request): RedirectResponse
    {
        Tax::create($request->validated());

        return redirect()->route('taxes.index')->with('status', 'Data pajak berhasil ditambahkan.');
    }

    public function edit(Tax $tax): View
    {
        return view('taxes.form', compact('tax'));
    }

    public function update(StoreTaxRequest $request, Tax $tax): RedirectResponse
    {
        DB::transaction(function () use ($request, $tax): void {
            $tax->update($request->validated());
            Product::query()->where('tax_id', $tax->getKey())->update([
                'tax_rate' => $tax->rate,
                'is_taxable' => (float) $tax->rate > 0,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('taxes.index')->with('status', 'Data pajak diperbarui. Tarif pada barang mengikuti master pajak; transaksi lama tetap memakai snapshot.');
    }

    public function toggleActive(Tax $tax): RedirectResponse
    {
        $tax->update(['is_active' => ! $tax->is_active]);

        return redirect()->route('taxes.index')->with('status', $tax->is_active ? 'Pajak diaktifkan.' : 'Pajak dinonaktifkan. Data historis transaksi tidak berubah.');
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        if ($tax->products()->exists() || $tax->purchaseDetails()->exists() || $tax->purchaseReturnDetails()->exists()) {
            throw ValidationException::withMessages([
                'tax' => 'Pajak sudah digunakan oleh barang atau transaksi. Nonaktifkan pajak ini agar data historis tetap aman.',
            ]);
        }

        $tax->delete();

        return redirect()->route('taxes.index')->with('status', 'Data pajak berhasil dihapus.');
    }
}
