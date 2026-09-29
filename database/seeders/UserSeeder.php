<?php

namespace Database\Seeders;

use App\Enums\WholesaleStatus;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('ADMIN_PASSWORD');

        if (app()->isProduction() && (blank($adminPassword) || blank(env('ADMIN_EMAIL')))) {
            throw new \RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding in production.');
        }

        $admin = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@goldenhive.test')],
            ['name' => 'Shop Admin', 'password' => $adminPassword ?: 'password', 'email_verified_at' => now()],
        );
        $admin->syncRoles(User::ROLE_ADMIN);

        // Demo accounts stay out of production databases.
        if (app()->isProduction()) {
            return;
        }

        User::firstOrCreate(
            ['email' => 'staff@goldenhive.test'],
            ['name' => 'Shop Staff', 'password' => 'password', 'email_verified_at' => now()],
        )->syncRoles(User::ROLE_STAFF);

        $amina = User::firstOrCreate(
            ['email' => 'amina@example.test'],
            ['name' => 'Amina Juma', 'phone' => '255712345678', 'password' => 'password', 'email_verified_at' => now()],
        );
        $amina->syncRoles(User::ROLE_CUSTOMER);
        if ($amina->addresses()->doesntExist()) {
            Address::factory()->for($amina)->create([
                'recipient_name' => 'Amina Juma',
                'phone' => '255712345678',
                'line1' => 'Plot 12, Mikocheni B',
                'city' => 'Dar es Salaam',
                'is_default' => true,
            ]);
        }

        User::firstOrCreate(
            ['email' => 'wholesale@example.test'],
            [
                'name' => 'Baraka Mushi',
                'phone' => '255755111222',
                'company_name' => 'Mama Lishe Groceries',
                'password' => 'password',
                'email_verified_at' => now(),
                'wholesale_status' => WholesaleStatus::Approved,
                'wholesale_approved_at' => now(),
            ],
        )->syncRoles(User::ROLE_CUSTOMER);

        User::firstOrCreate(
            ['email' => 'pending-wholesale@example.test'],
            [
                'name' => 'Neema Kessy',
                'phone' => '255765333444',
                'company_name' => 'Kessy Hotels Ltd',
                'password' => 'password',
                'email_verified_at' => now(),
                'wholesale_status' => WholesaleStatus::Pending,
            ],
        )->syncRoles(User::ROLE_CUSTOMER);

        if (User::role(User::ROLE_CUSTOMER)->count() < 14) {
            User::factory()->count(12)->customer()->create();
        }
    }
}
