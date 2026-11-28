<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    public function index(): View { return view('employees.index', ['employees' => Employee::with(['role', 'user'])->latest()->paginate(15)]); }
    public function create(): View { return view('employees.form', ['employee' => new Employee(), 'roles' => Role::orderBy('name')->get()]); }
    public function store(StoreEmployeeRequest $request, EmployeeService $service): RedirectResponse { $service->create($request->validated(), $request->user()); return redirect()->route('employees.index')->with('status', 'Data karyawan berhasil ditambahkan.'); }
    public function edit(Employee $employee): View { return view('employees.form', ['employee' => $employee, 'roles' => Role::orderBy('name')->get()]); }
    public function update(UpdateEmployeeRequest $request, Employee $employee, EmployeeService $service): RedirectResponse { $service->update($employee, $request->validated(), $request->user()); return redirect()->route('employees.index')->with('status', 'Data karyawan berhasil diperbarui.'); }
}
