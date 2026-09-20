<?php

namespace Tests\Feature\View\Components\Shop;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderTest extends TestCase
{
    use RefreshDatabase;

    private function url(): string
    {
        return route('pages.show', Page::create(['slug' => 'about-us', 'title' => 'About', 'body' => 'Hello']));
    }

    public function test_guests_are_offered_sign_in(): void
    {
        $this->get($this->url())
            ->assertSee(route('login'), false)
            ->assertSee('Sign in')
            ->assertDontSee('My account');
    }

    public function test_customers_see_their_account_link_but_not_the_admin_link(): void
    {
        $this->seed(RoleSeeder::class);

        $this->actingAs(User::factory()->customer()->create())
            ->get($this->url())
            ->assertSee('My account')
            ->assertDontSee('/admin');
    }

    public function test_staff_see_the_admin_link(): void
    {
        $this->seed(RoleSeeder::class);

        $this->actingAs(User::factory()->staff()->create())
            ->get($this->url())
            ->assertSee('/admin', false)
            ->assertSee('Admin');
    }

    public function test_does_not_link_to_pages_that_do_not_exist_yet(): void
    {
        $this->get($this->url())
            ->assertDontSee('/blog', false)
            ->assertDontSee('/wholesale', false)
            ->assertDontSee('/cart', false);
    }
}
