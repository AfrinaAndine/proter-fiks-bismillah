<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\PayablePayment;
use App\Models\OperationalExpense;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class VogilePayablePaymentAccessAndExpenseJournalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_only_head_admin_can_open_payable_payment_input_and_list(): void
    {
        $owner = $this->makeUser('Owner', 'owner-payable-input');
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-no-payable-input');
        $headAdmin = $this->makeUser('Kepala Admin', 'head-admin-payable-input');

        $this->assertFalse($owner->can('payable-payments.manage'));
        $this->assertTrue($owner->can('payable-payments.verify'));
        $this->assertTrue($headAdmin->can('payable-payments.manage'));
        $this->assertFalse($headAdmin->can('payable-payments.verify'));
        $this->assertFalse($buyer->can('payable-payments.manage'));
        $this->assertTrue(Role::findByName('Owner', 'web')->hasPermissionTo('payable-payments.verify'));
        $this->assertFalse(Role::findByName('Kepala Admin', 'web')->hasPermissionTo('payable-payments.verify'));
        $this->assertFalse(Role::findByName('Admin Piutang', 'web')->hasPermissionTo('payable-payments.verify'));
        $this->assertFalse(Role::findByName('Admin Piutang', 'web')->hasPermissionTo('receivable-payments.verify'));
        $this->assertTrue(Role::findByName('Kepala Admin', 'web')->hasPermissionTo('receivable-payments.verify'));

        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000091', 'name' => 'Supplier Pembayaran Kepala Admin']);
        Purchase::create([
            'invoice_number' => 'PM-00000000000000000091',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 150000,
            'status' => 'verified',
            'created_by' => $buyer->getKey(),
        ]);

        $this->actingAs($headAdmin)->get(route('payable-payments.create'))->assertOk()->assertSee('Sumber Dana')->assertSee('Kas')->assertSee('Bank')->assertSee('Nomor pembayaran dibuat otomatis')->assertSee('Faktur Pembelian yang Dibayar')->assertSee('PM-00000000000000000091')->assertSee('Supplier Pembayaran Kepala Admin');
        $this->actingAs($owner)->get(route('payable-payments.create'))->assertForbidden();
        $this->actingAs($buyer)->get(route('payable-payments.create'))->assertForbidden();

        $this->actingAs($headAdmin)->get(route('payable-payments.index'))
            ->assertOk()
            ->assertSee('Pembayaran Hutang')
            ->assertSee('Input Pembayaran Hutang')->assertSee('No. Pembayaran');

        $this->actingAs($owner)->get(route('payable-payments.verification-index'))
            ->assertOk()
            ->assertSee('Verif Hutang')
            ->assertSee('Belum ada pengajuan pembayaran utang yang menunggu verifikasi.');

        $this->actingAs($owner)->get(route('payable-payments.index'))->assertForbidden();
        $this->actingAs($headAdmin)->get(route('payable-payments.verification-index'))->assertForbidden();
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee('href="'.route('payable-payments.index').'"', false)
            ->assertSee(route('payable-payments.verification-index'));

        $this->actingAs($headAdmin)->get(route('dashboard'))->assertOk()
            ->assertSee(route('payable-payments.index'))
            ->assertDontSee(route('payable-payments.verification-index'));
    }

    public function test_head_admin_can_submit_and_owner_can_verify_payable_payment_using_bank(): void
    {
        $owner = $this->makeUser('Owner', 'owner-payable-bank');
        $headAdmin = $this->makeUser('Kepala Admin', 'head-admin-payable-bank');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000092',
            'name' => 'Supplier Uji Pembayaran Bank',
        ]);

        Purchase::create([
            'invoice_number' => 'PM-00000000000000000092',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-23',
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 250000,
            'status' => 'verified',
            'created_by' => $headAdmin->getKey(),
        ]);

        $this->actingAs($headAdmin)->post(route('payable-payments.store'), [
            'purchase_invoice_number' => 'PM-00000000000000000092',
            'transaction_date' => '2026-11-23',
            'payment_method' => 'bank',
            'payment_number' => 'NOMOR-MANUAL-TIDAK-BOLEH-DIPAKAI',
            'total' => 125000,
        ])->assertRedirect(route('payable-payments.index'));

        $payment = PayablePayment::query()->where('purchase_invoice_number', 'PM-00000000000000000092')->firstOrFail();
        $this->assertSame('bank', $payment->payment_method);
        $this->assertNotSame('NOMOR-MANUAL-TIDAK-BOLEH-DIPAKAI', $payment->payment_number);
        $this->assertMatchesRegularExpression('/^PH-\d+$/', $payment->payment_number);
        $this->assertSame('PM-00000000000000000092', $payment->purchase_invoice_number);
        $this->actingAs($owner)->get(route('payable-payments.verification-index'))
            ->assertOk()
            ->assertSee($payment->payment_number)
            ->assertSee('Periksa Detail')
            ->assertSee('Setuju')
            ->assertSee('Tolak')
            ->assertSee(route('payable-payments.verify', $payment), false)
            ->assertSee(route('payable-payments.reject', $payment), false);
        $this->actingAs($owner)->post(route('payable-payments.store'), [
            'purchase_invoice_number' => 'PM-00000000000000000092',
            'transaction_date' => '2026-11-23',
            'payment_method' => 'bank',
            'total' => 10000,
        ])->assertForbidden();
        $this->actingAs($owner)->get(route('payable-payments.show', $payment))->assertOk();
        $this->assertSame('pending', $payment->status);

        $this->actingAs($owner)
            ->get(route('payable-payments.show', ['payablePayment' => $payment, 'from' => 'verification']))
            ->assertOk()
            ->assertSee('Kembali ke Verif Hutang')
            ->assertSee('Rincian Faktur Pembelian Asal')
            ->assertSee('Posisi Saldo Utang')
            ->assertSee('Setujui Pembayaran')
            ->assertSee('Alasan Penolakan');

        $this->actingAs($owner)
            ->post(route('payable-payments.verify', $payment))
            ->assertRedirect();

        $payment->refresh();
        $this->assertNotNull($payment->reviewed_at);
        $this->actingAs($owner)
            ->get(route('payable-payments.show', $payment))
            ->assertOk()
            ->assertSee($payment->reviewed_at->format('d/m/Y H:i'));

        $this->actingAs($owner)->get(route('payable-payments.verification-index'))
            ->assertOk()
            ->assertDontSee($payment->payment_number);

        $entries = JournalEntry::query()
            ->where('source_type', 'payable_payment')
            ->where('source_id', $payment->getKey())
            ->get();

        $this->assertCount(2, $entries);
        $this->assertSame('2101', $entries->firstWhere('debit', '125000.00')->account_code);
        $this->assertSame('1102', $entries->firstWhere('credit', '125000.00')->account_code);
        $this->assertEquals($entries->sum('debit'), $entries->sum('credit'));

        $payment->reviewed_at = null;
        $payment->save();
        $this->actingAs($owner)
            ->get(route('payable-payments.show', $payment))
            ->assertOk()
            ->assertSee('pada —.');
    }

    public function test_expense_type_automatically_selects_coa_and_posts_balanced_journal(): void
    {
        $cashier = $this->makeUser('Kasir', 'cashier-expense-journal');
        $owner = $this->makeUser('Owner', 'owner-expense-journal');

        $this->actingAs($cashier)->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Jenis Beban')
            ->assertSee('Total Beban')
            ->assertSee('Keterangan')
            ->assertDontSee('name="account_code"', false);

        $response = $this->actingAs($cashier)->post(route('expenses.store'), [
            'expense_type' => '6103',
            'transaction_date' => '2026-11-23',
            'total' => 275000,
            'description' => 'Pembayaran listrik kantor',
        ]);

        $response->assertRedirect(route('expenses.index'));

        $expense = OperationalExpense::query()->latest('created_at')->firstOrFail();
        $this->assertSame('6103', $expense->account_code);
        $this->assertSame('Beban Listrik dan Air', $expense->name);
        $this->assertSame('Pembayaran listrik kantor', $expense->description);
        $this->assertSame('pending', $expense->status);
        $this->assertDatabaseMissing('journal_entries', ['source_type' => 'operational_expense', 'source_id' => $expense->getKey()]);
        $this->actingAs($cashier)->post(route('expenses.verify', $expense))->assertForbidden();
        $this->actingAs($owner)->post(route('expenses.verify', $expense))->assertRedirect(route('expenses.index'));
        $this->assertDatabaseHas('operational_expenses', [
            'id' => $expense->getKey(),
            'status' => 'verified',
            'reviewed_by' => $owner->getKey(),
        ]);
        $this->assertDatabaseHas('journal_entries', ['source_type' => 'operational_expense', 'source_id' => $expense->getKey()]);

        $entries = \App\Models\JournalEntry::query()
            ->where('source_type', 'operational_expense')
            ->where('source_id', $expense->getKey())
            ->get();

        $this->assertCount(2, $entries);
        $this->assertSame('6103', $entries->firstWhere('debit', '275000.00')->account_code);
        $this->assertSame('1101', $entries->firstWhere('credit', '275000.00')->account_code);
        $this->assertEquals($entries->sum('debit'), $entries->sum('credit'));
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 500), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
