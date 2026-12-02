<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogilePaymentVerificationDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_head_admin_can_review_payment_details_before_approval_or_rejection(): void
    {
        $sales = $this->makeUser('Sales', 'sales-payment-detail');
        $inputter = $this->makeUser('Admin Piutang', 'admin-piutang-payment-detail');
        $reviewer = $this->makeUser('Kepala Admin', 'head-admin-payment-detail');
        $customer = Customer::create([
            'id' => 'PL-00000000000000000081',
            'name' => 'Pelanggan Detail Uji',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000081',
            'name' => 'Produk Detail Uji',
            'category' => 'Barang Jadi',
            'unit' => 'PCS',
            'stock_quantity' => 10,
            'unit_price' => 100000,
        ]);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000081',
            'receipt_number' => 'FJ-TEST-00081',
            'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-11-20',
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 11,
            'tax_amount' => 11000,
            'sales_discount' => 0,
            'cash_discount_rate' => 0,
            'total' => 111000,
            'status' => 'verified',
            'created_by' => $sales->getKey(),
        ]);
        SaleDetail::create([
            'sale_id' => $sale->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);
        $payment = ReceivablePayment::create([
            'payment_number' => 'PP-00000000000000000081',
            'sale_id' => $sale->getKey(),
            'transaction_date' => '2026-11-28',
            'total' => 50000,
            'status' => 'pending',
            'created_by' => $inputter->getKey(),
        ]);

        // Admin Piutang menginput; Kepala Admin memeriksa antrean verifikasi.
        $this->actingAs($inputter)
            ->get(route('receivable-payments.index'))
            ->assertOk()
            ->assertSee('Pembayaran Piutang')
            ->assertSee('Input Pembayaran Piutang')
            ->assertSee($payment->payment_number)
            ->assertDontSee(route('receivable-payments.verification-index'));
        $this->actingAs($inputter)->get(route('receivable-payments.verification-index'))->assertForbidden();

        $verifiedPayment = ReceivablePayment::create([
            'payment_number' => 'PP-00000000000000000082',
            'sale_id' => $sale->getKey(),
            'transaction_date' => '2026-11-28',
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $sales->getKey(),
        ]);

        $this->actingAs($reviewer)
            ->get(route('receivable-payments.verification-index'))
            ->assertOk()
            ->assertSee('Verif Piutang')
            ->assertSee($payment->payment_number)
            ->assertDontSee($verifiedPayment->payment_number)
            ->assertSee('Periksa Detail');

        $this->actingAs($reviewer)
            ->get(route('receivable-payments.show', ['receivablePayment' => $payment, 'from' => 'verification']))
            ->assertOk()
            ->assertSee('Rincian Faktur Penjualan Asal')
            ->assertSee('Pelanggan Detail Uji')
            ->assertSee('Produk Detail Uji')
            ->assertSee('PPN 11,00%')
            ->assertSee('Posisi Saldo Piutang')
            ->assertSee('Setujui Pembayaran')
            ->assertSee('Alasan Penolakan')
            ->assertSee('Kembali ke Verif Piutang');

        // Admin Piutang dapat memverifikasi pengajuan yang dibuatnya sendiri sesuai alur kerja VOGILE.
        $this->actingAs($reviewer)
            ->post(route('receivable-payments.verify', $payment))
            ->assertRedirect(route('receivable-payments.verification-index'));

        $this->assertDatabaseHas('receivable_payments', [
            'payment_number' => $payment->payment_number,
            'status' => 'verified',
            'created_by' => $inputter->getKey(),
            'reviewed_by' => $reviewer->getKey(),
        ]);
        $this->assertDatabaseCount('journal_entries', 2);
        $this->actingAs($reviewer)
            ->get(route('receivable-payments.verification-index'))
            ->assertOk()
            ->assertDontSee($payment->payment_number);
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 980), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
