<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /** Registrasi hanya untuk karyawan aktif yang dibuat oleh Owner. */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $employee = Employee::query()->with('role')->lockForUpdate()->findOrFail($data['employee_code']);
            if (! $employee->is_active) abort(422, 'Data karyawan tidak aktif.');
            if ($employee->user_id) abort(422, 'Karyawan ini sudah memiliki akun.');
            if (strcasecmp($employee->company_email, $data['email']) !== 0) abort(422, 'Email tidak cocok dengan data karyawan.');

            $user = User::create(['name' => $employee->name, 'username' => $data['username'], 'email' => $employee->company_email, 'phone_number' => $employee->phone_number, 'password' => $data['password']]);
            $user->syncRoles([$employee->role]);
            $employee->update(['user_id' => $user->getKey()]);

            return $user;
        });
    }
}
