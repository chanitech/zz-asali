<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_new_registrations_become_customers(): void
    {
        $this->post('/register', [
            'name' => 'Amina Juma',
            'email' => 'amina@example.test',
            'phone' => '+255 712 345 678',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'amina@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole(User::ROLE_CUSTOMER));
        $this->assertFalse($user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_STAFF]));
        $this->assertSame('+255 712 345 678', $user->phone);
    }

    public function test_registration_rejects_a_malformed_phone_number(): void
    {
        $this->post('/register', [
            'name' => 'Amina Juma',
            'email' => 'amina@example.test',
            'phone' => 'call me maybe',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'amina@example.test']);
    }

    public function test_registration_cannot_grant_a_role(): void
    {
        $this->post('/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
            'wholesale_status' => 'approved',
        ]);

        $user = User::where('email', 'mallory@example.test')->firstOrFail();

        $this->assertFalse($user->hasRole(User::ROLE_ADMIN));
        $this->assertFalse($user->isWholesale());
    }

    public function test_admins_land_in_the_admin_panel_after_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_customers_land_on_their_dashboard_after_login(): void
    {
        $customer = User::factory()->customer()->create();

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_deactivated_accounts_cannot_log_in(): void
    {
        $customer = User::factory()->customer()->create(['is_active' => false]);

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
