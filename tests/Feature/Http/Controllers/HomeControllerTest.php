<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\BannerPlacement;
use App\Enums\WholesaleStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_falls_back_to_the_default_headline_when_the_hero_banner_is_switched_off(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'Old campaign', 'is_active' => false]);

        $this->get(route('home'))
            ->assertSeeText('Honey the way the bees made it')
            ->assertDontSeeText('Old campaign');
    }

    public function test_hides_a_banner_that_has_expired(): void
    {
        Banner::create(['placement' => BannerPlacement::HomeHero, 'title' => 'Expired campaign', 'ends_at' => now()->subDay()]);

        $this->get(route('home'))->assertDontSeeText('Expired campaign');
    }
}
