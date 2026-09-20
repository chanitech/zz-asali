<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate-style: re-seeding never overwrites what an admin has edited.
        $defaults = [
            'general' => [
                'shop.name' => 'Golden Hive Honey',
                'shop.tagline' => 'Pure. Raw. From the hive.',
                'shop.currency' => config('shop.currency'),
                'shop.tax_rate' => config('shop.tax_rate'),
                'seo.default_description' => 'Raw, unfiltered honey and hive products, harvested by local beekeepers and delivered to your door.',
            ],
            'contact' => [
                'contact.email' => 'hello@goldenhive.test',
                'contact.phone' => '+255 700 000 000',
                'contact.whatsapp' => config('shop.whatsapp_number'),
                'contact.address' => 'Mikocheni B, Dar es Salaam, Tanzania',
                'contact.hours' => 'Mon–Sat, 8:00–18:00',
                'contact.map_query' => 'Mikocheni B, Dar es Salaam',
            ],
            'social' => [
                'social.facebook' => '',
                'social.instagram' => '',
                'social.tiktok' => '',
                'social.youtube' => '',
            ],
        ];

        foreach ($defaults as $group => $values) {
            foreach ($values as $key => $value) {
                if (! Setting::query()->where('key', $key)->exists()) {
                    Setting::put($key, $value, $group);
                }
            }
        }
    }
}
