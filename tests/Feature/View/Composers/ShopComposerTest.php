<?php

namespace Tests\Feature\View\Composers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ShopComposerTest extends TestCase
{
    use RefreshDatabase;

    private function visitAnyPage(): TestResponse
    {
        $page = Page::firstOrCreate(['slug' => 'about-us'], ['title' => 'About', 'body' => 'Hello']);

        return $this->get(route('pages.show', $page));
    }

    public function test_the_menu_lists_active_categories_and_leaves_out_inactive_ones(): void
    {
        Category::factory()->create(['name' => 'Raw Honey']);
        Category::factory()->inactive()->create(['name' => 'Beekeeping Gear']);

        $this->visitAnyPage()
            ->assertSee('Raw Honey')
            ->assertDontSee('Beekeeping Gear');
    }

    public function test_the_cached_menu_follows_category_changes(): void
    {
        $category = Category::factory()->create(['name' => 'Old Name']);
        $this->visitAnyPage()->assertSee('Old Name');

        $category->update(['name' => 'New Name']);
        $this->visitAnyPage()->assertSee('New Name')->assertDontSee('Old Name');

        $category->update(['is_active' => false]);
        $this->visitAnyPage()->assertDontSee('New Name');

        $category->update(['is_active' => true]);
        $category->delete();
        $this->visitAnyPage()->assertDontSee('New Name');
    }

    public function test_the_site_name_tagline_and_announcement_come_from_settings(): void
    {
        Setting::put('shop.name', 'Hive of Gold');
        Setting::put('shop.tagline', 'Sweet as it gets');
        Setting::put('shop.announcement', 'Harvest week: free delivery');

        $this->visitAnyPage()
            ->assertSee('Hive of Gold')
            ->assertSee('Harvest week: free delivery')
            ->assertSee('<title>About · Hive of Gold</title>', false);
    }

    public function test_the_home_page_title_includes_the_tagline(): void
    {
        Setting::put('shop.name', 'Hive of Gold');
        Setting::put('shop.tagline', 'Sweet as it gets');

        $this->get(route('home'))->assertSee('<title>Hive of Gold · Sweet as it gets</title>', false);
    }

    public function test_the_footer_shows_contact_details_and_only_the_social_links_that_are_set(): void
    {
        Setting::put('contact.email', 'hello@hive.test');
        Setting::put('contact.phone', '+255 700 111 222');
        Setting::put('social.instagram', 'https://instagram.com/hive');
        Setting::put('social.facebook', '');

        $this->visitAnyPage()
            ->assertSee('hello@hive.test')
            ->assertSee('tel:+255700111222', false)
            ->assertSee('https://instagram.com/hive', false)
            ->assertDontSee('Facebook');
    }

    public function test_escapes_settings_that_contain_markup(): void
    {
        Setting::put('shop.announcement', '<script>alert("banner")</script>');

        $this->visitAnyPage()
            ->assertDontSee('<script>alert("banner")</script>', false)
            ->assertSee('&lt;script&gt;alert(', false);
    }
}
