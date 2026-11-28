<?php

use App\Models\Employee;
use App\Models\User;
use App\Services\CodeGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vogile:setup-owner', function (CodeGeneratorService $codes) {
    $owners = User::role('Owner')->with('employee')->get();

    if ($owners->count() > 1) {
        $this->error('Ditemukan lebih dari satu akun Owner. Periksa data pengguna secara manual sebelum setup awal.');
        return Command::FAILURE;
    }

    // Kompatibilitas: bila akun Owner lama sudah ada tetapi belum terhubung
    // ke Master Data Karyawan, hubungkan tanpa membuat akun atau password baru.
    if ($owners->count() === 1) {
        $owner = $owners->first();
        if ($owner->employee) {
            $this->info('Akun Owner sudah terhubung dengan Master Data Karyawan. Tidak ada perubahan.');
            return Command::SUCCESS;
        }

        $role = Role::findOrCreate('Owner', 'web');
        $existingEmployee = Employee::query()->where('company_email', $owner->email)->first();

        DB::transaction(function () use ($codes, $owner, $role, $existingEmployee) {
            if ($existingEmployee) {
                $existingEmployee->update([
                    'role_id' => $role->id,
                    'user_id' => $owner->id,
                    'is_active' => true,
                ]);
            } else {
                Employee::create([
                    'employee_code' => $codes->next('employee'),
                    'name' => $owner->name,
                    'company_email' => $owner->email,
                    'phone_number' => $owner->phone_number,
                    'role_id' => $role->id,
                    'user_id' => $owner->id,
                    'is_active' => true,
                ]);
            }
        });

        $this->info('Akun Owner yang sudah ada berhasil dihubungkan dengan Master Data Karyawan. Tidak diperlukan verifikasi email.');
        return Command::SUCCESS;
    }

    $name = trim((string) $this->ask('Nama Owner'));
    $email = strtolower(trim((string) $this->ask('Email perusahaan Owner')));
    $phone = trim((string) $this->ask('Nomor kontak (opsional)'));
    $username = trim((string) $this->ask('Username Owner'));
    $password = (string) $this->secret('Kata sandi Owner (minimal 8 karakter)');
    $passwordConfirmation = (string) $this->secret('Ulangi kata sandi Owner');

    if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $username === ''
        || strlen($password) < 8 || $password !== $passwordConfirmation) {
        $this->error('Nama, email valid, username, dan kata sandi minimal 8 karakter yang cocok wajib diisi.');
        return Command::FAILURE;
    }

    if (User::query()->where('email', $email)->orWhere('username', $username)->exists()
        || Employee::query()->where('company_email', $email)->exists()) {
        $this->error('Email atau username sudah digunakan. Periksa data sebelum mengulang setup.');
        return Command::FAILURE;
    }

    if (! $this->confirm('Buat akun Owner dan data karyawan awal sekarang?', true)) {
        $this->comment('Setup Owner dibatalkan.');
        return Command::SUCCESS;
    }

    DB::transaction(function () use ($codes, $name, $email, $phone, $username, $password) {
        $role = Role::findOrCreate('Owner', 'web');
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'phone_number' => $phone !== '' ? $phone : null,
            'password' => $password,
        ]);

        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => $codes->next('employee'),
            'name' => $name,
            'company_email' => $email,
            'phone_number' => $phone !== '' ? $phone : null,
            'role_id' => $role->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);
    });

    $this->info('Akun Owner berhasil dibuat dan dapat langsung digunakan untuk login. Tidak diperlukan verifikasi email.');
    return Command::SUCCESS;
})->purpose('Membuat atau menghubungkan akun Owner awal tanpa verifikasi email');
