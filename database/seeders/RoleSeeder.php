<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /** Permissions checked by the admin panel's policies. */
    public const PERMISSIONS = [
        'products.manage',
        'orders.manage',
        'customers.manage',
        'coupons.manage',
        'reviews.moderate',
        'content.manage',
        'shipping.manage',
        'settings.manage',
        'users.manage',
        'reports.view',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Admins also pass every check via Gate::before in AppServiceProvider.
        Role::findOrCreate(User::ROLE_ADMIN, 'web')->syncPermissions(self::PERMISSIONS);

        // Staff run the shop floor: orders and products, nothing else.
        Role::findOrCreate(User::ROLE_STAFF, 'web')->syncPermissions(['products.manage', 'orders.manage']);

        Role::findOrCreate(User::ROLE_CUSTOMER, 'web')->syncPermissions([]);
    }
}
