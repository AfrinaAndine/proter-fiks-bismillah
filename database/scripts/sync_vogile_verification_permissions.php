<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

$basePath = dirname(__DIR__, 2);

require $basePath . '/vendor/autoload.php';

$app = require $basePath . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $roles = DB::transaction(function (): array {
        $permissions = [];

        foreach ([
            'payable-payments.verify',
            'expenses.verify',
            'receivable-payments.verify',
        ] as $permissionName) {
            if ($permissionName === 'expenses.verify') {
                $permissions[$permissionName] = Permission::findOrCreate($permissionName, 'web');
                continue;
            }

            $permission = Permission::query()
                ->where('name', $permissionName)
                ->where('guard_name', 'web')
                ->first();

            if ($permission === null) {
                throw new RuntimeException(
                    "Permission '{$permissionName}' dengan guard 'web' tidak ditemukan."
                );
            }

            $permissions[$permissionName] = $permission;
        }

        $roles = [];

        foreach (['Owner', 'Kepala Admin', 'Admin Piutang'] as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role === null) {
                throw new RuntimeException("Role '{$roleName}' dengan guard 'web' tidak ditemukan.");
            }

            $roles[$roleName] = $role;
        }

        $roles['Owner']->givePermissionTo([
            $permissions['payable-payments.verify'],
            $permissions['expenses.verify'],
        ]);
        $roles['Kepala Admin']->revokePermissionTo($permissions['payable-payments.verify']);
        $roles['Kepala Admin']->givePermissionTo($permissions['receivable-payments.verify']);
        $roles['Admin Piutang']->revokePermissionTo($permissions['receivable-payments.verify']);

        return $roles;
    });

    $summary = [
        'Owner' => ['payable-payments.verify', 'expenses.verify'],
        'Kepala Admin' => ['payable-payments.verify', 'receivable-payments.verify'],
        'Admin Piutang' => ['receivable-payments.verify'],
    ];

    echo "Ringkasan assignment permission:\n";

    foreach ($summary as $roleName => $permissionNames) {
        $role = $roles[$roleName];
        $role->refresh();
        $role->load('permissions');

        echo "{$roleName}:\n";

        foreach ($permissionNames as $permissionName) {
            $assigned = $role->permissions->contains('name', $permissionName);
            echo '  - ' . $permissionName . ': ' . ($assigned ? 'diberikan' : 'tidak diberikan') . "\n";
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Gagal menyamakan assignment permission: {$exception->getMessage()}\n");
    exit(1);
}
