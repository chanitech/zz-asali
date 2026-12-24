<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\BannerPlacement;
use App\Enums\WholesaleStatus;
use App\Models\Apiary;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_featured_products_and_active_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Golden Jars']);
        Product::factory()->for($category)->featured()->withVariant()->create(['name' => 'Miombo Gold']);
        Product::factory()->for($category)->withVariant()->create(['name' => 'Plain Everyday Honey']);
        Category::factory()->inactive()->create(['name' => 'Hidden Gear']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Golden Jars')
            ->assertSeeText('Miombo Gold')
            ->assertDontSeeText('Hidden Gear');
    }

    public function test_kiswahili_visitors_see_product_cards_in_kiswahili(): void
    {
        $category = Category::factory()->create(['name' => 'Raw Honey', 'translations' => ['sw' => ['name' => 'Asali Mbichi']]]);
        Product::factory()->for($category)->featured()->withVariant()->create(['name' => 'Acacia Honey', 'translations' => ['sw' => ['name' => 'Asali ya Mikakaya']]]);

        $this->get(route('home', ['lang' => 'sw']))
            ->assertSeeText('Asali Mbichi')
            ->assertSeeText('Asali ya Mikakaya')
            ->assertDontSeeText('Raw Honey')
            ->assertDontSeeText('Acacia Honey');
    }

    public function test_does_not_feature_inactive_products_or_products_in_inactive_categories(): void
    {
        Product::factory()->featured()->inactive()->withVariant()->create(['name' => 'Switched Off Honey']);
        Product::factory()->for(Category::factory()->inactive())->featured()->withVariant()->create(['name' => 'Hidden Category Honey']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Switched Off Honey')
            ->assertDontSeeText('Hidden Category Honey');
    }

    public function test_shows_wholesale_only_products_to_approved_wholesale_accounts_only(): void
    {
        Product::factory()->featured()->wholesaleOnly()->withVariant()->create(['name' => 'Drum Of Trade Honey']);

        $this->get(route('home'))->assertDontSeeText('Drum Of Trade Honey');

        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSeeText('Drum Of Trade Honey');

        $this->actingAs(User::factory()->wholesale()->create())->get(route('home'))->assertSeeText('Drum Of Trade Honey');
    }

    public function test_hides_wholesale_products_from_accounts_whose_application_is_pending(): void
    {
        Product::factory()->featured()->wholesaleOnly()->withVariant()->create(['name' => 'Drum Of Trade Honey']);

        $applicant = User::factory()->wholesale(WholesaleStatus::Pending)->create();

        $this->actingAs($applicant)->get(route('home'))->assertDontSeeText('Drum Of Trade Honey');
    }

    public function test_shows_the_hero_copy_written_in_the_admin(): void
    {
        Banner::create([
            'placement' => BannerPlacement::HomeHero,
            'title' => 'Harvest season is here',
            'subtitle' => 'Fresh from the hive this week',
            'cta_label' => 'See the harvest',
            'cta_url' => '/shop',
        ]);

        $this->get(route('home'))
            ->assertSeeText('Harvest season is here')
            ->assertSeeText('Fresh from the hive this week')
            ->assertSeeText('See the harvest');
    }

    public function test_adds_up_the_apiary_totals_without_sorting_which_mariadb_rejects(): void
    {
        Apiary::create(['name' => 'Tabora Apiary', 'hives_count' => 420, 'beekeepers_count' => 18, 'region' => 'Tabora', 'is_active' => true]);
        Apiary::create(['name' => 'Morogoro Apiary', 'hives_count' => 260, 'beekeepers_count' => 11, 'region' => 'Morogoro', 'is_active' => true]);
        DB::enableQueryLog();

        $this->get(route('home'))->assertSee('countUp(680)', false)->assertSee('countUp(29)', false);

        $totals = collect(DB::getQueryLog())->pluck('query')->first(fn (string $query) => str_contains($query, 'SUM(hives_count)'));
        $this->assertStringNotContainsString('order by', $totals);
    }

    public function test_shows_every_live_hero_slide_in_order(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'Second slide', 'sort_order' => 2, 'is_active' => true]);
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'First slide', 'sort_order' => 1, 'is_active' => true]);

        $this->get(route('home'))->assertSeeTextInOrder(['First slide', 'Second slide']);
    }

    public function test_slides_without_an_uploaded_image_use_the_built_in_photos_in_turn(): void
    {
        foreach (['First', 'Second', 'Third', 'Fourth'] as $order => $title) {
            Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => $title, 'sort_order' => $order, 'is_active' => true]);
        }

        $this->get(route('home'))->assertSeeInOrder([
            asset('img/hero/slide-1.jpg'), asset('img/hero/slide-2.jpg'), asset('img/hero/slide-3.jpg'), asset('img/hero/slide-1.jpg'),
        ], false);
    }

    public function test_hero_titles_highlight_starred_words_and_escape_everything_else(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => '<b>Raw</b> honey from *the forest*', 'is_active' => true]);

        $this->get(route('home'))
            ->assertSee('&lt;b&gt;Raw&lt;/b&gt; honey from <span class="hero-accent">the forest</span>', false)
            ->assertDontSee('<b>Raw</b>', false);
    }

    public function test_kiswahili_visitors_see_the_kiswahili_slide_copy(): void
    {
        Banner::create([
            'placement' => BannerPlacement::HomeHero,
            'title' => 'Raw forest honey',
            'cta_label' => 'Shop now',
            'cta_url' => '/shop',
            'translations' => ['sw' => ['title' => 'Asali mbichi ya msitu']],
            'is_active' => true,
        ]);

        $this->get(route('home', ['lang' => 'sw']))
            ->assertSeeText('Asali mbichi ya msitu')
            ->assertSeeText('Shop now')
            ->assertDontSeeText('Raw forest honey');
    }

    public function test_falls_back_to_the_default_headline_when_the_hero_banner_is_switched_off(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'Old campaign', 'is_active' => false]);

        $this->get(route('home'))
            ->assertSeeText('Raw honey from Tanzania’s forests')
            ->assertDontSeeText('Old campaign');
    }

    public function test_hides_a_banner_that_has_expired(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'Expired campaign', 'ends_at' => now()->subDay()]);

        $this->get(route('home'))->assertDontSeeText('Expired campaign');
    }
}
