<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_remembers_the_language_and_returns_to_the_same_page_without_the_lang_query(): void
    {
        $response = $this->from(url('/shop?sort=newest&lang=en'))->get(route('locale.switch', 'sw'));

        $response->assertRedirect(url('/shop?sort=newest'))
            ->assertSessionHas('locale', 'sw')
            ->assertCookie('locale', 'sw');
        $this->get(route('home'))->assertSee('<html lang="sw">', false);
    }

    public function test_a_signed_in_shopper_keeps_the_language_on_their_account(): void
    {
        $user = User::factory()->create(['locale' => null]);

        $this->actingAs($user)->get(route('locale.switch', 'sw'));

        $this->assertSame('sw', $user->fresh()->locale);
    }

    public function test_an_unsupported_language_returns_404_and_changes_nothing(): void
    {
        $this->get('/lang/fr')
            ->assertNotFound()
            ->assertSessionMissing('locale');
    }

    public function test_goes_home_instead_of_back_to_another_site(): void
    {
        $this->from('http://honeypro.test.example.com/page')
            ->get(route('locale.switch', 'sw'))
            ->assertRedirect(url('/'));
    }
}
