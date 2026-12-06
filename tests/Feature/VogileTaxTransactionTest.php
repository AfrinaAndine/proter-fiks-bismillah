<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\TaxTransaction;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileTaxTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
        $this->journal('1102', '2026-01-01', 50000000, 0, 'Saldo bank');
        $this->journal('1101', '2026-01-01', 10000000, 0, 'Saldo kas');
        $this->journal('3101', '2026-01-01', 0, 60000000, 'Modal');
        $this->journal('1101', '2026-11-20', 20000000, 0, 'Penjualan tunai');
        $this->journal('4101', '2026-11-20', 0, 20000000, 'Penjualan');
    }

    /** Akun pajak tidak dibuat otomatis: diinput sendiri lewat Master COA (kode & nama bebas). */
    private function createOwnTaxAccounts(): void
    {
        ChartOfAccount::query()->create(['code' => '1199', 'name' => 'PPh 25 Dibayar di Muka', 'category' => 'Aset', 'normal_balance' => 'debit', 'account_group' => 'Aset Lancar', 'status' => 'active']);
        ChartOfAccount::query()->create(['code' => '8199', 'name' => 'Beban PPh Badan', 'category' => 'Beban', 'normal_balance' => 'debit', 'account_group' => 'Beban Pajak Penghasilan', 'status' => 'active']);
    }

    public function test_income_tax_is_suggested_from_profit_before_tax_and_paid_from_bank(): void
    {
        $this->createOwnTaxAccounts();
        $admin = $this->makeUser('Kepala Admin', 'kepala-pph');
        $owner = $this->makeUser('Owner', 'owner-pph');
        // Laba sebelum pajak 2026: penjualan 20.000.000 - beban gaji 5.000.000 = 15.000.000.
        $this->journal('6101', '2026-11-25', 5000000, 0, 'Beban gaji');
        $this->journal('1101', '2026-11-25', 0, 5000000, 'Bayar gaji');

        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph_badan_terutang', 'tax_year' => 2026]))->assertOk()
            ->assertViewHas('profitBeforeTax', 15000000.0)
            ->assertViewHas('suggestedAmount', 3300000.0)
            ->assertSee('22%');

        $tax = $this->submitAndVerify($admin, $owner, ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 3300000, 'settlement' => 'bank', 'debit_account_code' => '8199', 'reference_number' => 'SPT-2026']);
        $this->assertJournal($tax, '8199', '1102', 3300000);
        $this->assertSame('15000000.00', (string) $tax->fresh()->profit_before_tax);
        $this->assertSame('22.00', (string) $tax->fresh()->tax_rate);

        $this->actingAs($owner)->get(route('reports.income-statement', ['from' => '2026-01-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('profitBeforeTax', 15000000.0)
            ->assertViewHas('totalIncomeTax', 3300000.0)
            ->assertViewHas('netProfit', 11700000.0)
            ->assertSee('LABA (RUGI) BERSIH SETELAH PAJAK');
        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-12-31']))
            ->assertOk()->assertViewHas('isBalanced', true);
        $this->actingAs($admin)->get(route('tax-transactions.index'))->assertOk()->assertSee('Rp 3.300.000,00')->assertDontSee('Utang PPh Badan');

        // Tahun yang sama tidak boleh dicatat dua kali; tahun berikutnya belum ada laba.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 100000, 'settlement' => 'cash', 'debit_account_code' => '8199'])
            ->assertSessionHasErrors('tax_year');
        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph_badan_terutang', 'tax_year' => 2027]))->assertOk()->assertViewHas('suggestedAmount', 0.0);
    }

    public function test_income_tax_can_be_paid_directly_with_corrected_amount(): void
    {
        $this->createOwnTaxAccounts();
        $admin = $this->makeUser('Kepala Admin', 'kepala-bayar');
        $owner = $this->makeUser('Owner', 'owner-bayar');

        // Nominal koreksi fiskal berbeda dari usulan 22% x 20.000.000.
        $tax = $this->submitAndVerify($admin, $owner, ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 4000000, 'settlement' => 'bank', 'debit_account_code' => '8199']);
        $this->assertJournal($tax, '8199', '1102', 4000000);
        $this->assertSame('bank', $tax->fresh()->payment_method);
        
        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-12-31']))
            ->assertOk()->assertViewHas('isBalanced', true);
    }

    public function test_invalid_input_and_roles_are_enforced_and_rejection_creates_no_journal(): void
    {
        $this->createOwnTaxAccounts();
        $admin = $this->makeUser('Kepala Admin', 'kepala-reject');
        $owner = $this->makeUser('Owner', 'owner-reject');
        $kasir = $this->makeUser('Kasir', 'kasir-pajak');

        $this->actingAs($owner)->get(route('tax-transactions.create'))->assertForbidden();
        $this->actingAs($kasir)->get(route('tax-transactions.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Transaksi Pajak');
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 0, 'settlement' => 'utang'])
            ->assertSessionHasErrors(['amount', 'settlement', 'debit_account_code']);
        // Akun debit harus akun beban pajak penghasilan; akun kredit harus liabilitas.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 500000, 'settlement' => 'bank', 'debit_account_code' => '6101'])
            ->assertSessionHasErrors('debit_account_code');
        // Tidak ada lagi opsi dicatat sebagai utang: pajak selalu dibayar dari Kas/Bank.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 500000, 'settlement' => 'payable', 'debit_account_code' => '8199'])
            ->assertSessionHasErrors('settlement');

        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 500000, 'settlement' => 'cash', 'debit_account_code' => '8199']);
        $tax = TaxTransaction::query()->sole();
        $this->actingAs($admin)->post(route('tax-transactions.verify', $tax))->assertForbidden();
        $this->actingAs($owner)->post(route('tax-transactions.reject', $tax), ['reason' => 'Nominal belum sesuai SPT'])
            ->assertRedirect(route('tax-transactions.index'));

        $this->assertSame('rejected', $tax->fresh()->status);
        $this->assertSame(0, JournalEntry::query()->where('source_type', 'tax_transaction')->count());
        $this->actingAs($owner)->get(route('tax-transactions.index'))->assertOk()->assertSee('Nominal belum sesuai SPT');

        // Setelah ditolak, tahun yang sama boleh diajukan ulang.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 600000, 'settlement' => 'cash', 'debit_account_code' => '8199'])
            ->assertSessionHasNoErrors();
    }

    public function test_pph25_and_income_tax_accounts_are_provided_and_preselected(): void
    {
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1108', 'name' => 'PPh 25 Dibayar di Muka', 'category' => 'Aset']);
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '8101', 'name' => 'Beban Pajak Penghasilan', 'category' => 'Beban', 'account_group' => 'Beban Pajak Penghasilan']);
        foreach (['2106', '2107', '2108', '6111', '6112'] as $code) {
            $this->assertDatabaseMissing('chart_of_accounts', ['code' => $code]);
        }

        $admin = $this->makeUser('Kepala Admin', 'kepala-coa');
        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph_badan_terutang', 'tax_year' => 2026]))->assertOk()
            ->assertDontSee('Akun beban pajak belum ada di Master COA')
            ->assertSee('<option value="8101" selected>', false);
        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph25']))->assertOk()
            ->assertDontSee('Akun PPh 25 belum ada di Master COA')
            ->assertSee('<option value="1108" selected>', false)
            ->assertDontSee('Tarif PPh Badan')->assertDontSee('Catat sebagai utang');

        $this->assertFalse(Schema::hasColumn('taxes', 'journal_pattern'));
        $this->assertFalse(Schema::hasTable('tax_types'));
        $this->assertFalse(Route::has('tax-types.index'));
    }

    public function test_account_migration_skips_accounts_that_already_exist_by_name(): void
    {
        $migration = require database_path('migrations/2026_12_06_000100_add_pph25_and_income_tax_accounts.php');
        DB::table('chart_of_accounts')->where('code', '1108')->delete();
        DB::table('chart_of_accounts')->where('code', '8101')->update(['code' => '8150']);
        $migration->up();

        $this->assertSame(1, DB::table('chart_of_accounts')->where('name', 'Beban Pajak Penghasilan')->count());
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1108', 'name' => 'PPh 25 Dibayar di Muka']);
    }

    public function test_form_creates_tax_accounts_when_missing_without_running_seeder(): void
    {
        DB::table('chart_of_accounts')->whereIn('code', ['1108', '8101'])->delete();
        $admin = $this->makeUser('Kepala Admin', 'kepala-auto-coa');

        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph25', 'tax_year' => 2026]))->assertOk()
            ->assertSee('1108 - PPh 25 Dibayar di Muka')->assertDontSee('Akun PPh 25 belum ada di Master COA');
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '8101', 'name' => 'Beban Pajak Penghasilan']);
        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph25']))->assertOk();
        $this->assertSame(1, DB::table('chart_of_accounts')->where('name', 'PPh 25 Dibayar di Muka')->count());
    }

    public function test_missing_default_coa_accounts_are_added_without_touching_existing_ones(): void
    {
        $total = DB::table('chart_of_accounts')->count();
        DB::table('chart_of_accounts')->whereIn('code', ['1103', '6101'])->delete();
        DB::table('chart_of_accounts')->where('code', '1101')->update(['usage_description' => 'Diubah sendiri']);
        // Kode 1104 dipakai akun lain milik pengguna; Persediaan dihapus -> diberi kode kosong berikutnya.
        DB::table('chart_of_accounts')->where('code', '1104')->update(['name' => 'Akun Buatan Sendiri']);

        $this->seed(VogileCoaSeeder::class);
        $this->seed(VogileCoaSeeder::class);

        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1103', 'name' => 'Piutang Usaha']);
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '6101', 'name' => 'Beban Gaji']);
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1101', 'usage_description' => 'Diubah sendiri']);
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1104', 'name' => 'Akun Buatan Sendiri']);
        $this->assertSame(1, DB::table('chart_of_accounts')->where('name', 'Persediaan Barang Dagang')->count());
        $this->assertSame($total + 1, DB::table('chart_of_accounts')->count());
    }

    public function test_pph25_installments_are_compensated_and_remaining_is_paid_as_pph29(): void
    {
        $this->createOwnTaxAccounts();
        $admin = $this->makeUser('Kepala Admin', 'kepala-pph25');
        $owner = $this->makeUser('Owner', 'owner-pph25');
        // Laba sebelum pajak 2026 = 20.000.000 -> beban PPh Badan 22% = 4.400.000.

        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph25']))->assertOk()->assertSee('PPh 25 Dibayar di Muka');
        $first = $this->submitAndVerify($admin, $owner, ['transaction_type' => 'pph25', 'tax_month' => '2026-10', 'transaction_date' => '2026-11-15', 'amount' => 1000000, 'settlement' => 'bank', 'prepaid_account_code' => '1199']);
        $this->assertJournal($first, '1199', '1102', 1000000);
        $this->submitAndVerify($admin, $owner, ['transaction_type' => 'pph25', 'tax_month' => '2026-11', 'transaction_date' => '2026-12-15', 'amount' => 1000000, 'settlement' => 'cash', 'prepaid_account_code' => '1199']);

        // Masa yang sama tidak boleh dua kali; akun debit harus aset selain Kas/Bank.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['transaction_type' => 'pph25', 'tax_month' => '2026-11', 'transaction_date' => '2026-12-15', 'amount' => 5000, 'settlement' => 'bank', 'prepaid_account_code' => '1199'])
            ->assertSessionHasErrors('tax_month');
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['transaction_type' => 'pph25', 'tax_month' => '2026-09', 'transaction_date' => '2026-12-15', 'amount' => 5000, 'settlement' => 'bank', 'prepaid_account_code' => '1101'])
            ->assertSessionHasErrors('prepaid_account_code');

        // PPh 25 tidak mengurangi laba sebelum pajak.
        $this->actingAs($admin)->get(route('tax-transactions.create', ['type' => 'pph_badan_terutang', 'tax_year' => 2026]))->assertOk()
            ->assertViewHas('profitBeforeTax', 20000000.0)->assertViewHas('suggestedAmount', 4400000.0)
            ->assertViewHas('pph25Paid', 2000000.0)->assertViewHas('pph29Amount', 2400000.0);

        $yearEnd = $this->submitAndVerify($admin, $owner, ['transaction_type' => 'pph_badan_terutang', 'tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 4400000, 'settlement' => 'bank', 'debit_account_code' => '8199']);
        $lines = JournalEntry::query()->where('source_type', 'tax_transaction')->where('source_id', $yearEnd->id)->get();
        $this->assertCount(3, $lines);
        $this->assertEquals(4400000, $lines->where('account_code', '8199')->sum('debit'));
        $this->assertEquals(2000000, $lines->where('account_code', '1199')->sum('credit'));
        $this->assertEquals(2400000, $lines->where('account_code', '1102')->sum('credit'));
        $this->assertBalance('1199', 0);

        $this->actingAs($owner)->get(route('reports.income-statement', ['from' => '2026-01-01', 'to' => '2026-12-31']))->assertOk()
            ->assertViewHas('totalIncomeTax', 4400000.0)->assertViewHas('netProfit', 15600000.0);
        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-12-31']))->assertOk()->assertViewHas('isBalanced', true);
        $this->actingAs($owner)->get(route('tax-transactions.index'))->assertOk()->assertSee('PPh 25 (Angsuran Bulanan)')->assertSee('(PPh 29)');

        // Setelah akhir tahun dicatat, PPh 25 tahun itu tidak bisa ditambah.
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['transaction_type' => 'pph25', 'tax_month' => '2026-12', 'transaction_date' => '2026-12-31', 'amount' => 5000, 'settlement' => 'bank', 'prepaid_account_code' => '1199'])
            ->assertSessionHasErrors('tax_month');
    }

    public function test_year_end_waits_for_pending_pph25_and_overpayment_has_no_pph29(): void
    {
        $this->createOwnTaxAccounts();
        $admin = $this->makeUser('Kepala Admin', 'kepala-lebih');
        $owner = $this->makeUser('Owner', 'owner-lebih');

        $this->actingAs($admin)->post(route('tax-transactions.store'), ['transaction_type' => 'pph25', 'tax_month' => '2026-11', 'transaction_date' => '2026-12-10', 'amount' => 5000000, 'settlement' => 'bank', 'prepaid_account_code' => '1199'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('tax-transactions.store'), ['transaction_type' => 'pph_badan_terutang', 'tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 4400000, 'settlement' => 'bank', 'debit_account_code' => '8199'])
            ->assertSessionHasErrors('tax_year');

        $pending = TaxTransaction::query()->where('status', 'pending')->sole();
        $this->actingAs($owner)->post(route('tax-transactions.verify', $pending))->assertSessionHasNoErrors();

        // PPh 25 5.000.000 > beban 4.400.000: tidak ada PPh 29, sisa 600.000 tetap aset (lebih bayar).
        $yearEnd = $this->submitAndVerify($admin, $owner, ['transaction_type' => 'pph_badan_terutang', 'tax_year' => 2026, 'transaction_date' => '2026-12-31', 'amount' => 4400000, 'settlement' => 'bank', 'debit_account_code' => '8199']);
        $this->assertSame('4400000.00', (string) $yearEnd->fresh()->prepaid_amount);
        $this->assertCount(2, JournalEntry::query()->where('source_type', 'tax_transaction')->where('source_id', $yearEnd->id)->get());
        $this->assertBalance('1199', 600000);
    }

    private function submitAndVerify(User $admin, User $owner, array $payload): TaxTransaction
    {
        $this->actingAs($admin)->post(route('tax-transactions.store'), $payload)->assertSessionHasNoErrors();
        $tax = TaxTransaction::query()->where('status', 'pending')->orderByDesc('id')->firstOrFail();
        $this->actingAs($owner)->post(route('tax-transactions.verify', $tax))->assertSessionHasNoErrors();
        $this->assertSame('verified', $tax->fresh()->status);

        return $tax;
    }

    private function assertJournal(TaxTransaction $tax, string $debitCode, string $creditCode, float $amount): void
    {
        $lines = JournalEntry::query()->where('source_type', 'tax_transaction')->where('source_id', $tax->id)->get();
        $this->assertCount(2, $lines);
        $this->assertEquals($amount, $lines->where('account_code', $debitCode)->sum('debit'));
        $this->assertEquals($amount, $lines->where('account_code', $creditCode)->sum('credit'));
    }

    private function assertBalance(string $code, float $expected): void
    {
        $debit = (float) JournalEntry::query()->where('account_code', $code)->sum('debit');
        $credit = (float) JournalEntry::query()->where('account_code', $code)->sum('credit');
        $this->assertEqualsWithDelta($expected, abs($debit - $credit), 0.001, "Saldo akun {$code}");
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 900), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }

    private function journal(string $accountCode, string $date, float $debit, float $credit, string $description): void
    {
        JournalEntry::query()->create([
            'source_type' => 'tax-test',
            'source_id' => $description.'-'.$accountCode.'-'.$date,
            'account_code' => $accountCode,
            'debit' => $debit,
            'credit' => $credit,
            'description' => $description,
            'entry_date' => $date,
        ]);
    }
}
