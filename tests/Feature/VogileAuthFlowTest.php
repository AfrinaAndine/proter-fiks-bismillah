<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_employee_can_register_without_email_verification_and_receives_owner_assigned_role(): void
    {
        $role = Role::findByName('Sales', 'web');

        Employee::create([
            'employee_code' => 'KY-00000000000000000001',
            'name' => 'Karyawan Uji',
            'company_email' => 'sales.test@example.test',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $response = $this->post(route('register.store'), [
            'employee_code' => 'KY-00000000000000000001',
            'email' => 'sales.test@example.test',
            'username' => 'sales.test',
            'password' => 'PasswordUji123!',
            'password_confirmation' => 'PasswordUji123!',
        ]);

        $response->assertRedirect(route('login.role', ['role' => 'sales']));

        $user = User::query()->where('username', 'sales.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Sales'));
        $this->assertNull($user->email_verified_at);
        $this->assertSame($user->id, $user->employee->user_id);
    }

    public function test_owner_can_login_and_open_dashboard_without_email_verification(): void
    {
        $role = Role::findByName('Owner', 'web');
        $user = User::create([
            'name' => 'Owner Uji',
            'username' => 'owner.test',
            'email' => 'owner.test@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000002',
            'name' => 'Owner Uji',
            'company_email' => 'owner.test@example.test',
            'role_id' => $role->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'username' => 'owner.test',
            'password' => 'PasswordUji123!',
            'role' => 'owner',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_login_rejects_a_role_that_does_not_match_the_account(): void
    {
        $role = Role::findByName('Sales', 'web');
        $user = User::create([
            'name' => 'Sales Uji',
            'username' => 'sales.mismatch',
            'email' => 'sales.mismatch@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000003',
            'name' => 'Sales Uji',
            'company_email' => 'sales.mismatch@example.test',
            'role_id' => $role->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->from(route('login.role', ['role' => 'owner']))
            ->post(route('login.store'), [
                'username' => 'sales.mismatch',
                'password' => 'PasswordUji123!',
                'role' => 'owner',
            ])
            ->assertRedirect(route('login.role', ['role' => 'owner']))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }


    public function test_each_role_login_page_uses_a_slug_as_the_posted_role_value(): void
    {
        foreach ([
            'admin-penjualan', 'admin-pembelian', 'kepala-admin',
            'admin-piutang', 'sales', 'kasir', 'owner',
        ] as $slug) {
            $this->get(route('login.role', ['role' => $slug]))
                ->assertOk()
                ->assertSee('name="role" value="'.$slug.'"', false);
        }
    }

    public function test_login_rejects_an_invalid_role_slug(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'not-a-user',
                'password' => 'PasswordUji123!',
                'role' => 'super-admin',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_login_rejects_when_employee_master_role_and_user_role_are_inconsistent(): void
    {
        $salesRole = Role::findByName('Sales', 'web');
        $ownerRole = Role::findByName('Owner', 'web');
        $user = User::create([
            'name' => 'Sales Tidak Konsisten',
            'username' => 'sales.inconsistent',
            'email' => 'sales.inconsistent@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$salesRole]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000005',
            'name' => 'Sales Tidak Konsisten',
            'company_email' => 'sales.inconsistent@example.test',
            'role_id' => $ownerRole->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->from(route('login.role', ['role' => 'sales']))
            ->post(route('login.store'), [
                'username' => 'sales.inconsistent',
                'password' => 'PasswordUji123!',
                'role' => 'sales',
            ])
            ->assertRedirect(route('login.role', ['role' => 'sales']))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_deactivated_employee_is_logged_out_from_protected_pages(): void
    {
        $role = Role::findByName('Kasir', 'web');
        $user = User::create([
            'name' => 'Kasir Uji',
            'username' => 'kasir.test',
            'email' => 'kasir.test@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000004',
            'name' => 'Kasir Uji',
            'company_email' => 'kasir.test@example.test',
            'role_id' => $role->id,
            'user_id' => $user->id,
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
