<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Services\CodeGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View { return view('customers.index', ['customers' => Customer::query()->orderBy('name')->paginate(20)]); }
    public function create(): View { return view('customers.form', ['customer' => new Customer()]); }
    public function store(StoreCustomerRequest $request, CodeGeneratorService $codes): RedirectResponse
    {
        DB::transaction(fn () => Customer::create(['id' => $codes->next('customer'), ...$request->validated()]));
        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil ditambahkan.');
    }
    public function edit(Customer $customer): View { return view('customers.form', compact('customer')); }
    public function update(StoreCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());
        return redirect()->route('customers.index')->with('status', 'Data pelanggan berhasil diperbarui.');
    }
}
