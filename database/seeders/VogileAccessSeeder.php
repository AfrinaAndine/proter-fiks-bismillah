<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class VogileAccessSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view', 'products.view', 'products.manage', 'customers.manage', 'accounts.manage', 'employees.manage',
            'purchases.manage', 'purchases.verify', 'purchase-returns.manage', 'purchase-returns.verify',
            'payable-payments.manage', 'payable-payments.verify', 'sales.manage', 'sales.verify',
            'sale-returns.manage', 'receivable-payments.manage', 'receivable-payments.verify',
            'expenses.manage', 'expenses.view', 'expenses.verify', 'reports.financial.view', 'reports.purchase.view', 'reports.sales.view', 'reports.stock-card.view', 'anomalies.view', 'ocr.upload',
            'sales-invoices.print', 'sale-returns.print', 'receivable-payments.print',
            'suppliers.manage', 'taxes.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'Admin Pembelian' => ['dashboard.view', 'products.manage', 'suppliers.manage', 'taxes.manage', 'purchases.manage', 'purchase-returns.manage', 'ocr.upload', 'reports.stock-card.view', 'reports.purchase.view'],
            // Admin Piutang menginput pembayaran piutang; Kepala Admin memverifikasinya.
            'Admin Piutang' => ['dashboard.view', 'receivable-payments.manage', 'receivable-payments.print'],
            // Owner mengelola COA dan karyawan, melihat beban, serta memverifikasi utang dan beban.
            'Owner' => ['dashboard.view', 'accounts.manage', 'employees.manage', 'taxes.manage', 'payable-payments.verify', 'expenses.view', 'expenses.verify', 'reports.financial.view', 'reports.purchase.view', 'reports.sales.view', 'reports.stock-card.view', 'anomalies.view'],
            'Sales' => ['dashboard.view', 'products.view', 'customers.manage', 'sales.manage', 'reports.stock-card.view', 'reports.sales.view'],
            'Admin Penjualan' => ['dashboard.view', 'products.view', 'sale-returns.manage', 'sales.verify', 'reports.stock-card.view', 'reports.sales.view', 'sales-invoices.print', 'sale-returns.print'],
            'Kasir' => ['dashboard.view', 'expenses.manage'],
            // Kepala Admin menginput pembayaran utang dan memverifikasi pembayaran piutang.
            'Kepala Admin' => ['dashboard.view', 'taxes.manage', 'purchases.verify', 'purchase-returns.verify', 'payable-payments.manage', 'receivable-payments.verify'],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($rolePermissions);
        }
    }
}
