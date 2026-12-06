<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur Transaksi Pajak (beban PPh Badan terutang) yang dipakai bersama oleh migration.
 * Tidak menambah akun COA: akun pajak diinput sendiri lewat Master COA.
 * Semua langkah aman diulang (idempotent).
 */
class TaxTransactionSchema
{
    public static function ensure(): void
    {
        self::createTaxTransactions();
        self::addPermissions();
    }

    private static function createTaxTransactions(): void
    {
        if (Schema::hasTable('tax_transactions')) {
            Schema::table('tax_transactions', function (Blueprint $table): void {
                if (! Schema::hasColumn('tax_transactions', 'profit_before_tax')) {
                    $table->decimal('profit_before_tax', 18, 2)->nullable()->after('tax_period');
                }
                if (! Schema::hasColumn('tax_transactions', 'tax_rate')) {
                    $table->decimal('tax_rate', 5, 2)->nullable()->after('profit_before_tax');
                }
                if (! Schema::hasColumn('tax_transactions', 'prepaid_account_code')) {
                    // PPh 25 dibayar di muka yang dikompensasikan pada PPh Badan akhir tahun.
                    $table->string('prepaid_account_code')->nullable();
                }
                if (! Schema::hasColumn('tax_transactions', 'prepaid_amount')) {
                    $table->decimal('prepaid_amount', 18, 2)->nullable();
                }
            });

            return;
        }

        Schema::create('tax_transactions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('transaction_type', 30)->default('pph_badan_terutang');
            // Tahun pajak (YYYY) untuk PPh Badan akhir tahun, masa pajak (YYYY-MM) untuk PPh 25.
            $table->string('tax_period', 7);
            $table->decimal('profit_before_tax', 18, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->date('transaction_date');
            $table->string('debit_account_code');
            $table->string('credit_account_code');
            $table->string('payment_method', 10)->nullable();
            $table->string('prepaid_account_code')->nullable();
            $table->decimal('prepaid_amount', 18, 2)->nullable();
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'transaction_date']);
            $table->foreign('debit_account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('credit_account_code')->references('code')->on('chart_of_accounts')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /** Akun COA bawaan Transaksi Pajak: [kode, nama, kategori, saldo normal, kelompok, keterangan]. */
    public const TAX_ACCOUNTS = [
        ['1108', 'PPh 25 Dibayar di Muka', 'Aset', 'debit', 'Aset Lancar', 'Angsuran PPh 25 yang dikompensasikan pada PPh Badan akhir tahun'],
        ['8101', 'Beban Pajak Penghasilan', 'Beban', 'debit', 'Beban Pajak Penghasilan', 'Beban PPh Badan tahun berjalan'],
    ];

    /**
     * Memastikan akun PPh 25 Dibayar di Muka dan Beban Pajak Penghasilan ada.
     * Dilewati jika akun dengan nama yang sama sudah ada; jika kodenya terpakai,
     * dipakai kode kosong berikutnya. Dipanggil migration dan saat membuka form
     * Transaksi Pajak, jadi tidak perlu menjalankan seeder.
     */
    public static function ensureTaxAccounts(): void
    {
        if (! Schema::hasTable('chart_of_accounts')) {
            return;
        }

        foreach (self::TAX_ACCOUNTS as [$code, $name, $category, $normal, $group, $usage]) {
            if (\Illuminate\Support\Facades\DB::table('chart_of_accounts')->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }
            while (\Illuminate\Support\Facades\DB::table('chart_of_accounts')->where('code', $code)->exists()) {
                $code = (string) ((int) $code + 1);
            }
            \Illuminate\Support\Facades\DB::table('chart_of_accounts')->insert([
                'code' => $code, 'name' => $name, 'category' => $category, 'normal_balance' => $normal,
                'account_group' => $group, 'usage_description' => $usage, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private static function addPermissions(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        foreach (['tax-transactions.manage' => 'Kepala Admin', 'tax-transactions.verify' => 'Owner'] as $permissionName => $roleName) {
            $permission = \Spatie\Permission\Models\Permission::findOrCreate($permissionName, 'web');
            \Spatie\Permission\Models\Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
