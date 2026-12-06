<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileFinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_general_ledger_calculates_opening_balance_period_movements_and_closing_balance(): void
    {
        $owner = $this->makeOwner('owner-ledger-report');
        $this->journal('1101', '2026-01-01', 100000, 0, 'Saldo awal Kas', 'TX-OPEN-KAS');
        $this->journal('3101', '2026-01-01', 0, 100000, 'Modal awal', 'TX-OPEN-KAS');
        $this->journal('1101', '2026-01-05', 25000, 0, 'Penerimaan kas', 'TX-PENERIMAAN-KAS');
        $this->journal('4101', '2026-01-05', 0, 25000, 'Penerimaan kas', 'TX-PENERIMAAN-KAS');
        $this->journal('1101', '2026-01-10', 0, 10000, 'Pengeluaran kas', 'TX-PENGELUARAN-KAS');
        $this->journal('6101', '2026-01-10', 10000, 0, 'Pengeluaran kas', 'TX-PENGELUARAN-KAS');

        $response = $this->actingAs($owner)->get(route('reports.general-ledger', [
            'account_code' => '1101',
            'from' => '2026-01-05',
            'to' => '2026-01-31',
        ]));

        $response->assertOk()->assertViewHas('openingBalance', 100000.0)
            ->assertViewHas('periodDebit', 25000.0)
            ->assertViewHas('periodCredit', 10000.0)
            ->assertViewHas('closingBalance', 115000.0)
            ->assertSee('<td>Penjualan</td>', false)
            ->assertSee('<td>4101</td>', false);
        $this->assertCount(2, $response->viewData('entries'));
        $this->assertSame(115000.0, $response->viewData('entries')->last()['running_balance']);
    }

    public function test_income_statement_calculates_net_profit_from_coa_categories_and_groups(): void
    {
        $owner = $this->makeOwner('owner-income-report');
        $this->journal('4101', '2026-01-05', 0, 500000, 'Penjualan');
        $this->journal('4102', '2026-01-06', 20000, 0, 'Retur penjualan');
        $this->journal('5101', '2026-01-06', 200000, 0, 'HPP');
        $this->journal('6101', '2026-01-07', 100000, 0, 'Beban gaji');
        $this->journal('7101', '2026-01-08', 0, 50000, 'Pendapatan lain');
        $this->journal('7102', '2026-01-09', 10000, 0, 'Beban lain');

        $response = $this->actingAs($owner)->get(route('reports.income-statement', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]));

        $response->assertOk()
            ->assertViewHas('netSales', 480000.0)
            ->assertViewHas('grossProfit', 280000.0)
            ->assertViewHas('operatingProfit', 180000.0)
            ->assertViewHas('profitBeforeTax', 220000.0)
            ->assertViewHas('netProfit', null);
    }


    public function test_income_tax_is_not_assumed_when_tax_coa_exists_without_tax_journal(): void
    {
        $owner = $this->makeOwner('owner-tax-not-posted');
        ChartOfAccount::query()->create([
            'code' => '6199',
            'name' => 'Beban Pajak Penghasilan',
            'category' => 'Beban',
            'normal_balance' => 'debit',
            'account_group' => 'Beban Pajak Penghasilan',
            'status' => 'active',
        ]);
        $this->journal('4101', '2026-01-05', 0, 500000, 'Penjualan');
        $this->journal('6101', '2026-01-06', 100000, 0, 'Beban gaji');

        $response = $this->actingAs($owner)->get(route('reports.income-statement', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]));

        $response->assertOk()
            ->assertViewHas('profitBeforeTax', 400000.0)
            ->assertViewHas('netProfit', null)
            ->assertViewHas('incomeTaxAccountAvailable', false);
    }

    public function test_income_tax_is_deducted_once_when_tax_journal_is_recorded(): void
    {
        $owner = $this->makeOwner('owner-tax-posted');
        ChartOfAccount::query()->create([
            'code' => '6199',
            'name' => 'Beban Pajak Penghasilan',
            'category' => 'Beban',
            'normal_balance' => 'debit',
            'account_group' => 'Beban Pajak Penghasilan',
            'status' => 'active',
        ]);
        $this->journal('4101', '2026-01-05', 0, 500000, 'Penjualan');
        $this->journal('6101', '2026-01-06', 100000, 0, 'Beban gaji');
        $this->journal('6199', '2026-01-07', 20000, 0, 'Beban pajak penghasilan');
        $this->journal('1101', '2026-01-07', 0, 20000, 'Pembayaran pajak penghasilan');

        $response = $this->actingAs($owner)->get(route('reports.income-statement', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]));

        $response->assertOk()
            ->assertViewHas('profitBeforeTax', 400000.0)
            ->assertViewHas('totalIncomeTax', 20000.0)
            ->assertViewHas('netProfit', 380000.0)
            ->assertViewHas('incomeTaxAccountAvailable', true);
    }

    public function test_balance_sheet_includes_current_year_profit_in_equity_and_balances(): void
    {
        $owner = $this->makeOwner('owner-balance-sheet');
        $this->journal('1101', '2026-01-02', 1000000, 0, 'Kas awal');
        $this->journal('2101', '2026-01-02', 0, 200000, 'Utang usaha');
        $this->journal('3101', '2026-01-02', 0, 500000, 'Modal');
        $this->journal('4101', '2026-02-01', 0, 400000, 'Penjualan periode berjalan');
        $this->journal('6101', '2026-02-02', 100000, 0, 'Beban gaji');

        $response = $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-02-28']));

        $response->assertOk()
            ->assertViewHas('totalAssets', 1000000.0)
            ->assertViewHas('totalLiabilities', 200000.0)
            ->assertViewHas('totalEquityBeforeCurrentProfit', 500000.0)
            ->assertViewHas('currentYearProfit', 300000.0)
            ->assertViewHas('totalLiabilitiesAndEquity', 1000000.0)
            ->assertViewHas('difference', 0.0)
            ->assertViewHas('isBalanced', true);
    }

    public function test_balance_sheet_deducts_posted_income_tax_once_from_current_year_profit(): void
    {
        $owner = $this->makeOwner('owner-balance-tax-once');
        ChartOfAccount::query()->create([
            'code' => '6199',
            'name' => 'Beban Pajak Penghasilan',
            'category' => 'Beban',
            'normal_balance' => 'debit',
            'account_group' => 'Beban Pajak Penghasilan',
            'status' => 'active',
        ]);
        $this->journal('1101', '2026-01-02', 1000000, 0, 'Kas');
        $this->journal('2101', '2026-01-02', 0, 200000, 'Utang usaha');
        $this->journal('3101', '2026-01-02', 0, 500000, 'Modal');
        $this->journal('4101', '2026-02-01', 0, 400000, 'Penjualan');
        $this->journal('6101', '2026-02-02', 100000, 0, 'Beban gaji');
        $this->journal('6199', '2026-02-03', 20000, 0, 'Beban pajak');
        $this->journal('1101', '2026-02-03', 0, 20000, 'Pembayaran pajak');

        $response = $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-02-28']));

        $response->assertOk()
            ->assertViewHas('totalAssets', 980000.0)
            ->assertViewHas('currentYearProfit', 280000.0)
            ->assertViewHas('totalLiabilitiesAndEquity', 980000.0)
            ->assertViewHas('difference', 0.0)
            ->assertViewHas('isBalanced', true)
            ->assertViewHas('currentYearProfitIsBeforeTax', false);
    }

    public function test_financial_reports_are_read_only_and_do_not_create_report_tables(): void
    {
        $owner = $this->makeOwner('owner-financial-readonly');
        foreach (['general_ledgers', 'income_statements', 'balance_sheets', 'financial_reports'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Tabel laporan {$table} tidak boleh dibuat.");
        }

        foreach ([
            route('reports.general-ledger', ['account_code' => '1101']),
            route('reports.income-statement'),
            route('reports.balance-sheet'),
        ] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $response = $this->actingAs($owner)->get($url);
            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            $response->assertOk();
            $writes = collect($queries)->filter(fn (array $query): bool => preg_match('/^\s*(insert|update|delete|replace|truncate|alter|create|drop)\b/i', $query['query']) === 1);
            $this->assertCount(0, $writes, 'Membuka laporan keuangan hanya boleh membaca data melalui query.');
        }
    }

    public function test_financial_report_pages_show_subtotals_contra_accounts_and_print_button(): void
    {
        $owner = $this->makeOwner('owner-report-layout');
        $this->journal('1101', '2026-01-02', 1000000, 0, 'Kas awal', 'TX-SA');
        $this->journal('1201', '2026-01-02', 600000, 0, 'Peralatan', 'TX-SA');
        $this->journal('1202', '2026-01-02', 0, 100000, 'Akumulasi penyusutan', 'TX-SA');
        $this->journal('2101', '2026-01-02', 0, 300000, 'Utang usaha', 'TX-SA');
        $this->journal('3101', '2026-01-02', 0, 1200000, 'Modal', 'TX-SA');
        $this->journal('1101', '2026-02-01', 400000, 0, 'Penjualan', 'TX-PJ');
        $this->journal('4101', '2026-02-01', 0, 400000, 'Penjualan', 'TX-PJ');
        $this->journal('6101', '2026-02-02', 100000, 0, 'Beban gaji', 'TX-GJ');
        $this->journal('1101', '2026-02-02', 0, 100000, 'Beban gaji', 'TX-GJ');

        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-02-28']))
            ->assertOk()
            ->assertViewHas('isBalanced', true)
            ->assertSeeInOrder(['Aset Lancar', 'Total Aset Lancar', '1.300.000,00', 'Aset Tidak Lancar', '(100.000,00)', 'Total Aset Tidak Lancar', '500.000,00', 'TOTAL ASET', '1.800.000,00'])
            ->assertSeeInOrder(['TOTAL LIABILITAS', '300.000,00', 'Laba (Rugi) Tahun Berjalan', '300.000,00', 'TOTAL EKUITAS', '1.500.000,00', 'TOTAL LIABILITAS DAN EKUITAS', '1.800.000,00'])
            ->assertSee('Cetak / Simpan PDF');

        $this->actingAs($owner)->get(route('reports.income-statement', ['from' => '2026-01-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSeeInOrder(['Penjualan Bersih', '400.000,00', 'LABA BRUTO', 'Total Beban Operasional', '(100.000,00)', 'LABA (RUGI) OPERASI', '300.000,00', 'LABA (RUGI) SEBELUM PAJAK PENGHASILAN', '300.000,00'])
            ->assertSee('Cetak / Simpan PDF');
    }

    private function makeOwner(string $username): User
    {
        $role = Role::findByName('Owner', 'web');
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 800), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }

    private function journal(string $accountCode, string $date, float $debit, float $credit, string $description, ?string $sourceId = null): void
    {
        JournalEntry::query()->create([
            'source_type' => 'report-test',
            'source_id' => $sourceId ?? $description.'-'.$accountCode.'-'.$date,
            'account_code' => $accountCode,
            'debit' => $debit,
            'credit' => $credit,
            'description' => $description,
            'entry_date' => $date,
        ]);
    }

    public function test_balance_sheet_explains_when_no_journal_exists_until_selected_date(): void
    {
        $owner = $this->makeOwner('owner-empty-notice');
        $this->journal('1101', '2026-12-05', 1000000, 0, 'Kas');
        $this->journal('3101', '2026-12-05', 0, 1000000, 'Modal');

        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-11-30']))
            ->assertOk()->assertViewHas('hasJournalUntilAsOf', false)
            ->assertSee('Belum ada jurnal terverifikasi sampai')->assertSee('Jurnal pertama tercatat tanggal');
        $this->actingAs($owner)->get(route('reports.balance-sheet', ['as_of' => '2026-12-05']))
            ->assertOk()->assertViewHas('hasJournalUntilAsOf', true)->assertDontSee('Belum ada jurnal terverifikasi sampai');
    }

}
