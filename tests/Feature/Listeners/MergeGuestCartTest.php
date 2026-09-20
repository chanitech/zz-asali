<?php

namespace Tests\Feature\Listeners;

use App\Models\Cart;
use App\Models\User;
use App\Services\Cart\CartService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class MergeGuestCartTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_signing_in_moves_the_guest_cart_into_the_account_and_clears_the_cookie(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant();
        $guest = $this->cartFor(null, [[$variant, 2]]);

        $this->withUnencryptedCookie(CartService::COOKIE, $guest->token)
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect()
            ->assertCookieExpired(CartService::COOKIE);

        $this->assertModelMissing($guest);
        $line = Cart::where('user_id', $user->id)->sole()->items()->sole();
        $this->assertSame($variant->id, $line->product_variant_id);
        $this->assertSame(2, $line->quantity);
    }

    public function test_the_guest_lines_join_what_the_account_already_had(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 50);
        $this->cartFor($user, [[$variant, 1]]);
        $guest = $this->cartFor(null, [[$variant, 2]]);

        $this->withUnencryptedCookie(CartService::COOKIE, $guest->token)
            ->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(3, Cart::where('user_id', $user->id)->sole()->items()->sole()->quantity);
    }

    public function test_registering_also_brings_the_guest_cart_along(): void
    {
        $this->seed(RoleSeeder::class);
        $guest = $this->cartFor(null, [[$this->variant(), 4]]);

        $this->withUnencryptedCookie(CartService::COOKIE, $guest->token)
            ->post('/register', [
                'name' => 'Amina Juma',
                'email' => 'amina@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect();

        $user = User::where('email', 'amina@example.com')->sole();
        $this->assertSame(4, Cart::where('user_id', $user->id)->sole()->items()->sole()->quantity);
        $this->assertModelMissing($guest);
    }

    public function test_signing_in_without_a_guest_cart_leaves_the_account_cart_alone(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user, [[$this->variant(), 2]]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();

        $this->assertSame(2, $cart->items()->sole()->quantity);
        $this->assertDatabaseCount('carts', 1);
    }

    public function test_an_unknown_cookie_changes_nothing_and_is_cleared(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user, [[$this->variant(), 2]]);

        $this->withUnencryptedCookie(CartService::COOKIE, 'stale-token')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertCookieExpired(CartService::COOKIE);

        $this->assertSame(2, $cart->items()->sole()->quantity);
    }
}
