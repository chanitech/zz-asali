<?php

namespace Tests\Feature\Models;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_translated_returns_the_kiswahili_copy_to_kiswahili_visitors(): void
    {
        Setting::putMany(['shop.tagline' => 'Pure wildflower honey', 'shop.tagline_sw' => 'Asali ya Maua Asili']);

        app()->setLocale('sw');
        $this->assertSame('Asali ya Maua Asili', Setting::translated('shop.tagline'));

        app()->setLocale('en');
        $this->assertSame('Pure wildflower honey', Setting::translated('shop.tagline'));
    }

    public function test_translated_falls_back_to_english_when_the_kiswahili_copy_is_blank(): void
    {
        Setting::putMany(['shop.tagline' => 'Pure wildflower honey', 'shop.tagline_sw' => '']);
        app()->setLocale('sw');

        $this->assertSame('Pure wildflower honey', Setting::translated('shop.tagline'));
    }
}
