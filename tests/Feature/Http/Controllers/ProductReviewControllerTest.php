<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ProductReviewControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function eligibleCustomer(Product $product): User
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->for($product)->priced(10000, 10)->create();
        $order = $this->placedOrder([[$variant, 1]], user: $user);
        $order->update(['status' => OrderStatus::Delivered]);

        return $user;
    }

    public function test_an_eligible_customer_sees_the_review_form(): void
    {
        $product = Product::factory()->create();
        $user = $this->eligibleCustomer($product);

        $this->actingAs($user)->get(route('products.reviews.create', $product))
            ->assertOk()
            ->assertSeeText($product->name);
    }

    public function test_someone_who_never_bought_it_is_forbidden(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('products.reviews.create', $product))->assertForbidden();
    }

    public function test_a_guest_is_sent_to_log_in(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.reviews.create', $product))->assertRedirect(route('login'));
    }

    public function test_submits_a_review_pending_moderation_and_marked_verified(): void
    {
        $product = Product::factory()->create();
        $user = $this->eligibleCustomer($product);

        $this->actingAs($user)->post(route('products.reviews.store', $product), [
            'rating' => 5, 'title' => 'Wonderful', 'body' => 'Best honey I have ever had, will buy again.',
        ])->assertRedirect(route('account.reviews.index'));

        $review = Review::sole();
        $this->assertSame($product->id, $review->product_id);
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame(5, $review->rating);
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertTrue($review->is_verified_purchase);
        $this->assertNotNull($review->order_id);
    }

    public function test_someone_ineligible_cannot_submit_by_posting_directly(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('products.reviews.store', $product), [
            'rating' => 5, 'body' => 'Trying to sneak a review in without buying anything at all.',
        ])->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public static function invalidReviews(): array
    {
        return [
            'missing rating' => [['rating' => '', 'body' => 'A body long enough to pass validation checks.'], 'rating'],
            'rating out of range' => [['rating' => 6, 'body' => 'A body long enough to pass validation checks.'], 'rating'],
            'body too short' => [['rating' => 5, 'body' => 'Too short'], 'body'],
            'missing body' => [['rating' => 5, 'body' => ''], 'body'],
        ];
    }

    #[DataProvider('invalidReviews')]
    public function test_rejects_invalid_input(array $payload, string $field): void
    {
        $product = Product::factory()->create();
        $user = $this->eligibleCustomer($product);

        $this->actingAs($user)->post(route('products.reviews.store', $product), $payload)->assertSessionHasErrors($field);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_cannot_review_the_same_product_twice(): void
    {
        $product = Product::factory()->create();
        $user = $this->eligibleCustomer($product);
        Review::factory()->for($product)->for($user)->create();

        $this->actingAs($user)->post(route('products.reviews.store', $product), [
            'rating' => 4, 'body' => 'Another attempt at reviewing the same product again.',
        ])->assertForbidden();

        $this->assertSame(1, Review::count());
    }

    public function test_is_rate_limited_after_five_attempts_in_an_hour(): void
    {
        $product = Product::factory()->create();
        $user = $this->eligibleCustomer($product);

        foreach (range(1, 5) as $i) {
            $other = Product::factory()->create();
            $this->eligibleCustomer($other);
            $this->actingAs($user)->post(route('products.reviews.store', $other), ['rating' => 5, 'body' => 'A body long enough to pass validation checks.']);
        }

        $sixth = Product::factory()->create();
        $this->eligibleCustomer($sixth);

        $this->actingAs($user)->post(route('products.reviews.store', $sixth), ['rating' => 5, 'body' => 'A body long enough to pass validation checks.'])
            ->assertStatus(429);
    }
}
