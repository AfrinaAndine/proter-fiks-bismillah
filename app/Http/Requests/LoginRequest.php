<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Support\LoginRoleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => trim((string) $this->input('username')),
            'role' => strtolower(trim((string) $this->input('role'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            // Form mengirim slug, bukan nama role yang ditampilkan kepada pengguna.
            'role' => ['required', 'string', Rule::in(array_keys(LoginRoleCatalog::roles()))],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function authenticate(): void
    {
        $roleSlug = (string) $this->input('role');
        $expectedRoleName = LoginRoleCatalog::roleName($roleSlug);

        if ($expectedRoleName === null) {
            throw ValidationException::withMessages([
                'username' => 'Pilihan akses tidak valid. Silakan pilih role melalui menu Login.',
            ]);
        }

        if (! Auth::guard('web')->attempt(
            $this->only('username', 'password'),
            $this->boolean('remember')
        )) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi tidak sesuai.',
            ]);
        }

        $user = Auth::guard('web')->user();
        $employee = $user
            ? Employee::query()->with('role')->where('user_id', $user->getKey())->first()
            : null;
        $expectedRole = Role::query()
            ->where('name', $expectedRoleName)
            ->where('guard_name', 'web')
            ->first();

        $assignedRoles = $user?->getRoleNames()->all() ?? [];
        $userHasOnlyExpectedRole = count($assignedRoles) === 1
            && $assignedRoles[0] === $expectedRoleName;

        $employeeMatchesRole = $employee !== null
            && $expectedRole !== null
            && (int) $employee->role_id === (int) $expectedRole->getKey()
            && $employee->role !== null
            && $employee->role->name === $expectedRoleName
            && $employee->role->guard_name === 'web';

        $employeeMatchesUser = $employee !== null
            && (int) $employee->user_id === (int) $user?->getKey()
            && strtolower(trim((string) $employee->company_email)) === strtolower(trim((string) $user?->email));

        if (! $employee || ! $employee->is_active || ! $userHasOnlyExpectedRole || ! $employeeMatchesRole || ! $employeeMatchesUser) {
            $this->terminateInvalidLoginSession();

            $message = ! $employee || ! $employee->is_active
                ? 'Akun tidak aktif atau belum terhubung dengan Master Data Karyawan. Hubungi Owner.'
                : 'Role akun tidak sesuai dengan Master Data Karyawan atau pilihan akses. Silakan pilih role yang benar atau hubungi Owner.';

            throw ValidationException::withMessages([
                'username' => $message,
            ]);
        }
    }

    private function terminateInvalidLoginSession(): void
    {
        Auth::guard('web')->logout();
        $this->session()->invalidate();
        $this->session()->regenerateToken();
    }
}
