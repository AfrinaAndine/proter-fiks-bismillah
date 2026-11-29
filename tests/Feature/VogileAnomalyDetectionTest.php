<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileAnomalyDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_owner_can_open_anomaly_dashboard_and_read_only_rules_flag_self_approval_and_missing_receipt(): void
    {
        $owner = $this->makeUser('Owner', 'owner.anomaly');
        $supplier = $this->makeSupplier();
        $purchase = $this->makePurchase($owner, $supplier, 'PM-ANOMALY-0001');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($owner)->get(route('anomalies.index'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Deteksi Anomali')
            ->assertSee('Analisis Forensik AI')
            ->assertSee('SOD_SELF_APPROVAL')
            ->assertSee('MISSING_RECEIPT')
            ->assertSee($purchase->invoice_number)
            ->assertSee('Kritis')
            ->assertSee('Aturan Deterministik');

        $this->assertSame(
            [],
            collect($queries)->filter(fn (array $query): bool => preg_match('/^\s*(insert|update|delete|replace|truncate|alter|create|drop)\b/i', $query['query']) === 1)->values()->all(),
            'Membuka dashboard anomali hanya boleh membaca data; tidak boleh mengubah jurnal, FIFO, atau status transaksi.',
        );

        $this->assertDatabaseHas('purchases', [
            'invoice_number' => $purchase->invoice_number,
            'status' => 'verified',
            'reviewed_by' => $owner->id,
            'receipt_path' => null,
        ]);
    }

    public function test_non_owner_roles_are_forbidden_from_anomaly_dashboard(): void
    {
        foreach (['Admin Pembelian', 'Admin Piutang', 'Sales', 'Admin Penjualan', 'Kasir', 'Kepala Admin'] as $index => $role) {
            $user = $this->makeUser($role, 'non.owner.'.$index);

            $this->actingAs($user)
                ->get(route('anomalies.index'))
                ->assertForbidden();
        }
    }

    public function test_ai_rescan_uses_gemini_response_when_provider_available(): void
    {
        config([
            'services.gemini.api_key' => 'test-anomaly-key',
            'services.gemini.model' => 'models/gemini-3-flash-preview',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'executive_summary' => 'Pengujian analisis forensik Gemini untuk Owner.',
                            'top_patterns' => ['Pola uji pertama', 'Pola uji kedua'],
                            'recommended_actions' => ['Tindakan uji satu', 'Tindakan uji dua', 'Tindakan uji tiga'],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $owner = $this->makeUser('Owner', 'owner.anomaly.ai');

        $this->actingAs($owner)
            ->get(route('anomalies.index', ['ai' => 1]))
            ->assertOk()
            ->assertSee('Gemini AI')
            ->assertSee('Pengujian analisis forensik Gemini untuk Owner.')
            ->assertSee('Pola uji pertama')
            ->assertSee('Tindakan uji tiga');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'models/gemini-3-flash-preview:generateContent')
                && str_contains($request->url(), 'key=test-anomaly-key');
        });
    }

    public function test_ai_rescan_falls_back_when_api_key_missing(): void
    {
        $owner = $this->makeUser('Owner', 'owner.anomaly.fallback');

        config(['services.gemini.api_key' => '']);
        Http::fake();

        $this->actingAs($owner)
            ->get(route('anomalies.index', ['ai' => 1]))
            ->assertOk()
            ->assertSee('Aturan Deterministik')
            ->assertSee('GEMINI_API_KEY belum diatur');

        Http::assertNothingSent();
    }

    public function test_ai_rescan_falls_back_when_provider_fails(): void
    {
        $owner = $this->makeUser('Owner', 'owner.anomaly.provider');

        config(['services.gemini.api_key' => 'broken-key']);
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'quota exceeded']], 429),
        ]);

        $this->actingAs($owner)
            ->get(route('anomalies.index', ['ai' => 1]))
            ->assertOk()
            ->assertSee('Aturan Deterministik')
            ->assertSee('status 429');

        Http::assertSentCount(1);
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 210), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }

    private function makeSupplier(): Supplier
    {
        return Supplier::create([
            'supplier_code' => 'VD-00000000000000000210',
            'name' => 'Supplier Uji Anomali',
        ]);
    }

    private function makePurchase(User $owner, Supplier $supplier, string $invoiceNumber): Purchase
    {
        return Purchase::create([
            'invoice_number' => $invoiceNumber,
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 11,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 1500000,
            'status' => 'verified',
            'created_by' => $owner->getKey(),
            'reviewed_by' => $owner->getKey(),
            'reviewed_at' => now(),
        ]);
    }
}
