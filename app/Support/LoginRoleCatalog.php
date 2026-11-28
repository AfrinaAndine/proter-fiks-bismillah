<?php

namespace App\Support;

/**
 * Daftar role yang dapat dipilih pada halaman login publik VOGILE.
 * Slug dipakai di URL/form; nama role tetap dicocokkan dengan Spatie Permission.
 */
final class LoginRoleCatalog
{
    private const ROLES = [
        'admin-penjualan' => 'Admin Penjualan',
        'admin-pembelian' => 'Admin Pembelian',
        'kepala-admin' => 'Kepala Admin',
        'admin-piutang' => 'Admin Piutang',
        'sales' => 'Sales',
        'kasir' => 'Kasir',
        'owner' => 'Owner',
    ];

    private const DIVISIONS = [
        'admin-penjualan' => 'Divisi Penjualan',
        'admin-pembelian' => 'Divisi Pengadaan',
        'kepala-admin' => 'Koordinator Administrasi',
        'admin-piutang' => 'Divisi Keuangan',
        'sales' => 'Tim Penjualan',
        'kasir' => 'Operasional Transaksi',
        'owner' => 'Pimpinan Perusahaan',
    ];

    public static function roles(): array
    {
        return self::ROLES;
    }

    public static function divisions(): array
    {
        return self::DIVISIONS;
    }

    public static function roleName(string $slug): ?string
    {
        return self::ROLES[$slug] ?? null;
    }

    public static function slugForRole(?string $roleName): ?string
    {
        if ($roleName === null) {
            return null;
        }

        $slug = array_search($roleName, self::ROLES, true);

        return is_string($slug) ? $slug : null;
    }
}
