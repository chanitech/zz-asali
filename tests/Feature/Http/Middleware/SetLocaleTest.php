<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_visitors_see_the_default_language_chosen_in_settings(): void
    {
        Setting::put('shop.default_locale', 'sw');

        $this->get(route('home'))
            ->assertSee('<html lang="sw">', false)
            ->assertSeeText('Nunua asali');
    }

    public function test_the_settings_choice_overrides_the_configured_default(): void
    {
        config(['shop.default_locale' => 'sw']);
        Setting::put('shop.default_locale', 'en');

        $this->get(route('home'))->assertSee('<html lang="en">', false);
    }

    public function test_falls_back_to_the_configured_default_without_a_setting(): void
    {
        config(['shop.default_locale' => 'sw']);

        $this->get(route('home'))->assertSee('<html lang="sw">', false);
    }

    public function test_a_lang_link_switches_the_language_for_the_rest_of_the_visit(): void
    {
        $this->get(route('home', ['lang' => 'sw']))->assertSessionHas('locale', 'sw');

        $this->get(route('home'))->assertSee('<html lang="sw">', false);
    }

    public function test_ignores_an_unsupported_lang_link(): void
    {
        $this->get(route('home', ['lang' => 'fr']))
            ->assertSee('<html lang="en">', false)
            ->assertSessionMissing('locale');
    }

    public function test_the_choice_made_this_visit_beats_the_account_language(): void
    {
        $user = User::factory()->create(['locale' => 'sw']);

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertSee('<html lang="en">', false);
    }

    public function test_a_signed_in_shopper_gets_their_account_language(): void
    {
        $user = User::factory()->create(['locale' => 'sw']);

        $this->actingAs($user)->get(route('home'))->assertSee('<html lang="sw">', false);
    }

    public function test_a_returning_guest_gets_the_language_saved_in_their_cookie(): void
    {
        $this->withCookie('locale', 'sw')->get(route('home'))->assertSee('<html lang="sw">', false);
    }

    public function test_the_admin_panel_stays_in_english(): void
    {
        $this->withSession(['locale' => 'sw'])
            ->get('/admin/login')
            ->assertSee('lang="en"', false);
    }
}
