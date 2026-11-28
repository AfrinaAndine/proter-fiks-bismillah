<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EmployeeService
{
    public function __construct(private readonly CodeGeneratorService $codes) {}

    public function create(array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($data, $actor) {
            $employee = Employee::create([
                ...$data,
                'employee_code' => $this->codes->next('employee'),
            ]);

            $this->log($employee, $actor, 'created', null, $employee->only([
                'name', 'company_email', 'phone_number', 'role_id', 'is_active',
            ]));

            return $employee;
        });
    }

    public function update(Employee $employee, array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $data, $actor) {
            $employee = Employee::query()->with('user')->lockForUpdate()->findOrFail($employee->getKey());
            $before = $employee->only(['name', 'company_email', 'phone_number', 'role_id', 'is_active']);

            // Owner tidak boleh tanpa sengaja menonaktifkan atau mengubah role akunnya sendiri.
            if ((int) $employee->user_id === (int) $actor->getKey()
                && ((int) $data['role_id'] !== (int) $employee->role_id || ! (bool) $data['is_active'])) {
                throw ValidationException::withMessages([
                    'role_id' => 'Perubahan role atau status akun Owner sendiri tidak diperbolehkan dari halaman ini.',
                ]);
            }

            $employee->update($data);

            if ($employee->user) {
                $role = Role::query()->findOrFail($employee->role_id);
                $employee->user->syncRoles([$role]);
                $employee->user->update([
                    'name' => $employee->name,
                    'email' => $employee->company_email,
                    'phone_number' => $employee->phone_number,
                ]);
            }

            $this->log(
                $employee,
                $actor,
                $before['is_active'] && ! $employee->is_active ? 'deactivated' : 'updated',
                $before,
                $employee->only(['name', 'company_email', 'phone_number', 'role_id', 'is_active']),
            );

            return $employee;
        });
    }

    private function log(Employee $employee, User $actor, string $type, ?array $before, array $after): void
    {
        DB::table('employee_change_logs')->insert([
            'employee_code' => $employee->getKey(),
            'changed_by' => $actor->getKey(),
            'change_type' => $type,
            'before_data' => $before ? json_encode($before) : null,
            'after_data' => json_encode($after),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
