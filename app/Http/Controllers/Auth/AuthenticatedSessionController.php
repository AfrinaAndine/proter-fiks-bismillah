<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\RegistrationService;
use App\Support\LoginRoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function selectRole(): View
    {
        return view('auth.role-select', [
            'roles' => LoginRoleCatalog::roles(),
            'divisions' => LoginRoleCatalog::divisions(),
        ]);
    }

    public function create(string $role): View
    {
        $roleName = LoginRoleCatalog::roleName($role);
        abort_unless($roleName !== null, 404);

        return view('auth.login', [
            'role' => $roleName,
            'roleSlug' => $role,
            'divisions' => LoginRoleCatalog::divisions(),
        ]);
    }

    public function createRegistration(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, RegistrationService $service): RedirectResponse
    {
        $user = $service->register($request->validated());
        $roleName = $user->getRoleNames()->first();
        $roleSlug = LoginRoleCatalog::slugForRole($roleName);

        abort_unless($roleSlug !== null, 500, 'Role akun tidak memiliki halaman login yang sesuai.');

        return redirect()
            ->route('login.role', ['role' => $roleSlug])
            ->with('status', 'Registrasi berhasil. Silakan login menggunakan username dan kata sandi Anda.');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        // Semua pengguna selalu masuk ke dashboard; isi dashboard dan menu
        // ditampilkan berdasarkan permission role akun dari database.
        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
