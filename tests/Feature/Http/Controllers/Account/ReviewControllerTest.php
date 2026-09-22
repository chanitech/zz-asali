<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_the_customers_own_reviews_with_their_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Forest Honey']);
        Review::factory()->for($product)->for($user)->pending()->create(['title' => 'Lovely']);
        Review::factory()->create(['title' => 'Not mine']);

        $response = $this->actingAs($user)->get(route('account.reviews.index'))->assertOk();

        $response->assertSeeText('Forest Honey');
        $response->assertSeeText('Lovely');
        $response->assertSeeText('Pending');
        $response->assertDontSeeText('Not mine');
    }

    public function test_shows_an_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('account.reviews.index'))->assertSeeText("haven't reviewed anything yet");
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('account.reviews.index'))->assertRedirect(route('login'));
    }
}
