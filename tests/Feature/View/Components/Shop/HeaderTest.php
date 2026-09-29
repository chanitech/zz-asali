<?php

namespace Tests\Feature\View\Components\Shop;

use App\Models\Cart;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderTest extends TestCase
{
    use RefreshDatabase;

    private function url(): string
    {
        return route('pages.show', Page::firstOrCreate(['slug' => 'about-us'], ['title' => 'About', 'body' => 'Hello']));
    }

    public function test_offers_both_languages_and_marks_the_current_one(): void
    {
        $this->get($this->url().'?lang=sw')->assertSeeInOrder([
            'href="'.route('locale.switch', 'sw').'"', 'title="Kiswahili"', 'aria-current="true"',
            'href="'.route('locale.switch', 'en').'"', 'title="English"',
        ], false);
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
            ->assertDontSee('/wholesale', false);
    }

    public function test_shows_the_cart_button_with_the_number_of_items_in_it(): void
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->for(Product::factory())->priced(1000, 10)->create();
        Cart::factory()->forUser($user)->create()->items()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

        $this->actingAs($user)->get($this->url())->assertSee('Cart, 3 items');
    }

    public function test_the_cart_button_shows_zero_for_a_shopper_without_a_cart(): void
    {
        $this->get($this->url())->assertSee('Cart, 0 items');
    }

    public function test_the_menu_links_home(): void
    {
        $this->get($this->url())
            ->assertSee(route('home'), false)
            ->assertSeeText('Home');
    }

    public function test_the_home_link_is_marked_current_on_the_home_page(): void
    {
        $this->get(route('home'))->assertSee('aria-current="page"', false);
    }
}
