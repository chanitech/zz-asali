<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_shows_counts_and_an_empty_state_with_no_orders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('No orders yet');
    }

    public function test_shows_up_to_three_recent_orders_and_the_total_count(): void
    {
        $user = User::factory()->create();
        $orders = collect(range(1, 4))->map(fn () => $this->placedOrder(user: $user));
        $oldest = $orders->sortBy('id')->first();
        $recent = $orders->sortByDesc('id')->take(3);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $response->assertSeeText('4');

        foreach ($recent as $order) {
            $response->assertSee(route('account.orders.show', $order), false);
        }

        $response->assertDontSee(route('account.orders.show', $oldest), false);
    }

    public function test_never_shows_another_customers_orders(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        $this->placedOrder(user: $stranger);

        $this->actingAs($user)->get(route('dashboard'))->assertSeeText('No orders yet');
    }
}
