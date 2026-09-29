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
                'shop.name' => 'Z&Z Asali',
                'shop.tagline' => 'Pure wildflower honey',
                'shop.tagline_sw' => 'Asali ya Maua Asili',
                'shop.default_locale' => config('shop.default_locale'),
                'shop.currency' => config('shop.currency'),
                'shop.tax_rate' => config('shop.tax_rate'),
                'seo.default_description' => 'Raw honey (unheated) from clean Tanzanian forests. 100% authentic, never mixed with sugar or chemicals. Available in Dar es Salaam — Buguruni Sokoni and Kariakoo.',
                'seo.default_description_sw' => 'Asali mbichi (isiyopitishwa moto) kutoka misitu safi ya Tanzania. 100% asili, haijachanganywa na sukari wala kemikali. Inapatikana Dar es Salaam — Buguruni Sokoni na Kariakoo.',
            ],
            'contact' => [
                'contact.email' => env('SHOP_EMAIL', 'hello@zzasali.test'),
                'contact.phone' => '+255 716 086 246',
                'contact.whatsapp' => config('shop.whatsapp_number'),
                'contact.address' => 'Buguruni Sokoni & Kariakoo, Dar es Salaam, Tanzania',
                'contact.hours' => 'Mon–Sat, 8:00–18:00',
                'contact.hours_sw' => 'Jumatatu–Jumamosi, saa 2:00 asubuhi – saa 12:00 jioni',
                'contact.map_query' => 'Buguruni Sokoni, Dar es Salaam',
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
