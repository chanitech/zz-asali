<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Production needs only the essentials. Demo customers, orders, reviews
     * and blog posts are for local and staging use.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            SettingsSeeder::class,
            CategorySeeder::class,
            AttributeSeeder::class,
            ShippingSeeder::class,
            ProductSeeder::class,
            ContentSeeder::class,
            SwahiliContentSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                BlogPostSeeder::class,
                DemoOrderSeeder::class,
            ]);
        }
    }
}
