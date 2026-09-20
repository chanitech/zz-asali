<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_staff_can_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertOk();
    }

    public function test_customers_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->customer()->create())->get('/admin')->assertForbidden();
    }

    public function test_users_without_a_role_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_deactivated_staff_cannot_open_the_admin_panel(): void
    {
        $staff = User::factory()->staff()->create(['is_active' => false]);

        $this->actingAs($staff)->get('/admin')->assertForbidden();
    }

    public function test_staff_only_hold_order_and_product_permissions(): void
    {
        $staff = User::factory()->staff()->create();

        $this->assertTrue($staff->can('orders.manage'));
        $this->assertTrue($staff->can('products.manage'));
        $this->assertFalse($staff->can('settings.manage'));
        $this->assertFalse($staff->can('users.manage'));
        $this->assertFalse($staff->can('coupons.manage'));
    }

    public function test_admin_passes_every_permission_check(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (RoleSeeder::PERMISSIONS as $permission) {
            $this->assertTrue($admin->can($permission), $permission);
        }
    }

    public function test_customers_hold_no_permissions(): void
    {
        $customer = User::factory()->customer()->create();

        foreach (RoleSeeder::PERMISSIONS as $permission) {
            $this->assertFalse($customer->can($permission), $permission);
        }
    }

    public function test_role_seeder_can_run_twice(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permissions', count(RoleSeeder::PERMISSIONS));
    }
}
