<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileReportsQueryOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_reports_and_stock_card_do_not_have_dedicated_storage_tables(): void
    {
        foreach ([
            'reports',
            'purchase_reports',
            'sales_reports',
            'return_reports',
            'payable_reports',
            'receivable_reports',
            'financial_reports',
            'general_ledgers',
            'income_statements',
            'balance_sheets',
            'anomaly_reports',
            'stock_cards',
            'stock_card_movements',
        ] as $table) {
            $this->assertFalse(
                Schema::hasTable($table),
                "Tabel {$table} tidak boleh dibuat. Laporan harus dibentuk melalui query."
            );
        }
    }

    public function test_stock_card_page_is_read_only_and_uses_queries(): void
    {
        $role = Role::findByName('Admin Pembelian', 'web');
        $user = User::create([
            'name' => 'Admin Pembelian Uji',
            'username' => 'buyer.report.query',
            'email' => 'buyer.report.query@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);
        Employee::create([
            'employee_code' => 'KY-00000000000000009991',
            'name' => 'Admin Pembelian Uji',
            'company_email' => 'buyer.report.query@example.test',
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        Product::create([
            'code' => 'BR-00000000000000009991',
            'name' => 'Barang Uji Stock Card',
            'category' => 'Bahan Baku',
            'stock_quantity' => 0,
            'unit_price' => 1000,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($user)->get(route('reports.stock-card', [
            'product_code' => 'BR-00000000000000009991',
        ]));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Barang Uji Stock Card')
            ->assertSee('Kartu Stok per Barang — Metode FIFO')
            ->assertSee('Saldo Awal (Belum Ada Mutasi)')
            ->assertSee('Saldo akhir berdasarkan layer FIFO')
            ->assertSee('Belum ada layer FIFO');

        $this->assertSame([], collect($queries)->filter(function (array $query): bool {
            return preg_match('/^\s*(insert|update|delete|replace|truncate|alter|create|drop)\b/i', $query['query']) === 1;
        })->values()->all(), 'Membuka Stock Card hanya boleh membaca data; tidak boleh menulis hasil laporan ke database.');

        $this->assertDatabaseHas('products', [
            'code' => 'BR-00000000000000009991',
            'stock_quantity' => 0,
        ]);
    }
}
