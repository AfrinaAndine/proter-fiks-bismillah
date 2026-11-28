<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Models\Supplier;
use App\Services\CodeGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View { return view('suppliers.index', ['suppliers' => Supplier::query()->orderBy('name')->paginate(20)]); }
    public function create(): View { return view('suppliers.form', ['supplier' => new Supplier()]); }
    public function store(StoreSupplierRequest $request, CodeGeneratorService $codes): RedirectResponse
    {
        DB::transaction(fn () => Supplier::create(['supplier_code' => $codes->next('supplier'), ...$request->validated()]));
        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil ditambahkan.');
    }
    public function edit(Supplier $supplier): View { return view('suppliers.form', compact('supplier')); }
    public function update(StoreSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());
        return redirect()->route('suppliers.index')->with('status', 'Data supplier berhasil diperbarui.');
    }
}
