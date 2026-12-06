<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\OperationalExpense;
use App\Models\User;
use App\Services\JournalPostingService;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileJournalApprovalAndControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_journal_general_is_a_read_only_controller_page(): void
    {
        $owner = $this->makeUser('Owner', 'owner-journal-index');
        $this->actingAs($owner)->get(route('journals.index'))
            ->assertOk()->assertSee('Jurnal Umum')->assertSee('Jurnal yang Tercatat')->assertSee('Dari tanggal')->assertSee('Sampai tanggal')->assertDontSee('Akun COA')->assertDontSee('Jenis sumber');
        $this->assertNull(app('router')->getRoutes()->getByName('journals.store'));
    }

    public function test_journal_groups_sale_revenue_tax_and_hpp_under_the_same_sale_number(): void
    {
        $owner = $this->makeUser('Owner', 'owner-journal-sale-group');
        $saleId = 'PJ-00000000000000000077';

        // Insert deliberately in reverse order. The journal screen must keep
        // one sale grouped and show every debit row before any credit row.
        foreach ([
            ['sale_hpp', '5101', 500, 0, 'HPP Penjualan '.$saleId],
            ['sale_hpp', '1104', 0, 500, 'HPP Penjualan '.$saleId],
            ['sale_revenue', '1101', 1110, 0, 'Penjualan '.$saleId],
            ['sale_revenue', '4101', 0, 1000, 'Penjualan '.$saleId],
            ['sale_revenue', '1101', 110, 0, 'PPN Keluaran Penjualan '.$saleId],
            ['sale_revenue', '2105', 0, 110, 'PPN Keluaran Penjualan '.$saleId],
        ] as [$sourceType, $accountCode, $debit, $credit, $description]) {
            JournalEntry::query()->create([
                'source_type' => $sourceType,
                'source_id' => $saleId,
                'account_code' => $accountCode,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $description,
                'entry_date' => '2026-11-28',
            ]);
        }

        $response = $this->actingAs($owner)->get(route('journals.index'));
        // Semua baris debit untuk transaksi tersebut harus muncul lebih dahulu,
        // baru seluruh baris kredit tanpa pola debit-kredit selang-seling.
        $response->assertOk()
            ->assertSee('Keterangan')
            ->assertSee('Penjualan · '.$saleId)
            ->assertSeeInOrder([
            'Kas', 'Kas', 'Harga Pokok Penjualan',
            'Penjualan', 'PPN Keluaran', 'Persediaan Barang Dagang',
        ]);
    }

    public function test_expense_waits_for_owner_verification_before_journal_posting(): void
    {
        $cashier = $this->makeUser('Kasir', 'cashier-expense-pending');
        $owner = $this->makeUser('Owner', 'owner-expense-review');

        $this->actingAs($cashier)->post(route('expenses.store'), [
            'expense_type' => '6103', 'transaction_date' => '2026-11-23',
            'total' => 125000, 'description' => 'Tagihan listrik',
        ])->assertRedirect(route('expenses.index'));

        $expense = OperationalExpense::query()->latest('created_at')->firstOrFail();
        $this->assertSame('pending', $expense->status);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->actingAs($cashier)->post(route('expenses.verify', $expense))->assertForbidden();
        $this->actingAs($owner)->get(route('expenses.index'))->assertOk()
            ->assertSee(route('expenses.verify', $expense), false);
        $this->actingAs($owner)->post(route('expenses.verify', $expense))
            ->assertRedirect(route('expenses.index'));
        $this->assertDatabaseHas('operational_expenses', [
            'id' => $expense->getKey(),
            'status' => 'verified',
            'reviewed_by' => $owner->getKey(),
        ]);
        $this->assertDatabaseCount('journal_entries', 2);
        $entries = JournalEntry::query()->where('source_type', 'operational_expense')->where('source_id', $expense->getKey())->get();
        $this->assertCount(2, $entries);
        $this->assertEquals($entries->sum('debit'), $entries->sum('credit'));
    }

    public function test_journal_posting_service_rejects_unverified_sources(): void
    {
        $cashier = $this->makeUser('Kasir', 'cashier-expense-guard');
        $account = ChartOfAccount::query()->where('code', '6103')->firstOrFail();
        $expense = OperationalExpense::query()->create([
            'id' => 'BO-00000000000000000091', 'account_code' => $account->code,
            'name' => $account->name, 'transaction_date' => '2026-11-23', 'total' => 100000,
            'description' => 'Belum diverifikasi', 'status' => 'pending', 'created_by' => $cashier->getKey(),
        ]);

        try {
            app(JournalPostingService::class)->postPairWithSelectedDebit(
                $account->code, 'cash', 'operational_expense', $expense->getKey(),
                '2026-11-23', 'Uji jurnal pending', 100000
            );
            $this->fail('Jurnal tidak boleh dibuat untuk transaksi pending.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('journal', $exception->errors());
        }
        $this->assertDatabaseCount('journal_entries', 0);
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create([
            'name' => $username, 'username' => $username,
            'email' => $username.'@example.test', 'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);
        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 910), 20, '0', STR_PAD_LEFT),
            'name' => $username, 'company_email' => $user->email,
            'role_id' => $role->id, 'user_id' => $user->getKey(), 'is_active' => true,
        ]);
        return $user;
    }
}
