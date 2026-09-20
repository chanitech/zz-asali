<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    /** @var array<string, string> */
    private const CONTACT = [
        'name' => 'Amina Juma',
        'email' => 'amina@example.com',
        'phone' => '+255 712 345 678',
        'line1' => 'Plot 12, Mikocheni B',
        'city' => 'Dar es Salaam',
    ];

    /**
     * @param  array<string, mixed>  $values
     */
    private function fillIn(Testable $checkout, array $values): Testable
    {
        foreach ($values as $property => $value) {
            $checkout->set($property, $value);
        }

        return $checkout;
    }

    private function guestCheckout(Cart $cart): Testable
    {
        return Livewire::withCookie(CartService::COOKIE, $cart->token)->test(Checkout::class);
    }

    public function test_sends_shoppers_with_an_empty_cart_back_to_the_cart(): void
    {
        Livewire::test(Checkout::class)->assertRedirect(route('cart.index'));
    }

    public function test_the_page_is_kept_out_of_search_engines(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->withUnencryptedCookie(CartService::COOKIE, $cart->token)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_offers_guests_a_way_to_sign_in_first(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->guestCheckout($cart)->assertSee('Sign in')->assertSee('continue as a guest');
    }

    public function test_prefills_a_signed_in_shoppers_details_and_default_address(): void
    {
        $this->darZone();
        $user = User::factory()->create(['name' => 'Baraka Mushi', 'email' => 'baraka@example.com', 'phone' => '255755111222']);
        Address::factory()->for($user)->create(['line1' => 'Old Street', 'is_default' => false]);
        $default = Address::factory()->for($user)->create([
            'recipient_name' => 'Baraka M.', 'phone' => '255700000001', 'line1' => 'Plot 9, Msasani',
            'city' => 'Dar es Salaam', 'region' => 'Dar es Salaam', 'is_default' => true,
        ]);
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(Checkout::class)
            ->assertSet('email', 'baraka@example.com')
            ->assertSet('addressId', $default->id)
            ->assertSet('name', 'Baraka M.')
            ->assertSet('phone', '255700000001')
            ->assertSet('line1', 'Plot 9, Msasani')
            ->assertSet('region', 'Dar es Salaam')
            ->assertSet('shippingMethodId', $default->id ? ShippingMethod::orderBy('sort_order')->orderBy('id')->value('id') : null);
    }

    public function test_choosing_a_region_lists_its_delivery_methods_and_selects_the_first(): void
    {
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(price: 20000), 1]]);
        $standard = $zone->methods()->where('name', 'Standard delivery')->value('id');

        $this->guestCheckout($cart)
            ->assertSee('Choose your region above to see delivery options.')
            ->set('region', 'Dar es Salaam')
            ->assertSet('shippingMethodId', $standard)
            ->assertSee('Standard delivery')
            ->assertSee('Express delivery')
            ->assertSee('TSh 5,000')
            ->assertSee('TSh 10,000');
    }

    public function test_the_delivery_methods_follow_the_region(): void
    {
        $this->darZone();
        $this->restZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->guestCheckout($cart)
            ->set('region', 'Arusha')
            ->assertSee('Bus parcel')
            ->assertDontSee('Express delivery');
    }

    public function test_says_so_when_the_region_is_not_served(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->guestCheckout($cart)
            ->set('region', 'Arusha')
            ->assertSee("We can't deliver to Arusha yet.", false)
            ->assertSet('shippingMethodId', null);
    }

    public function test_shows_free_delivery_and_the_final_total_at_the_threshold(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(price: 60000), 2]]);

        $this->guestCheckout($cart)
            ->assertSee('Choose a method')
            ->set('region', 'Dar es Salaam')
            ->assertSee('Free')
            ->assertSee('TSh 120,000');
    }

    public function test_the_total_includes_delivery_and_the_discount(): void
    {
        $this->darZone();
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);
        $cart = $this->cartFor(null, [[$this->variant(price: 20000), 2]], $coupon);

        $this->guestCheckout($cart)
            ->set('region', 'Dar es Salaam')
            ->assertSee('Discount (WELCOME10)')
            ->assertSee('TSh 41,000');
    }

    public function test_an_empty_form_explains_what_is_missing(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->guestCheckout($cart)
            ->call('placeOrder')
            ->assertHasErrors(['name', 'email', 'phone', 'line1', 'city', 'region', 'shippingMethodId'])
            ->assertSee('The name field is required.')
            ->assertSee('The email field is required.')
            ->assertSee('The phone field is required.')
            ->assertSee('The address field is required.')
            ->assertSee('Choose your region.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_asks_for_a_delivery_option_when_a_region_is_chosen_but_no_method_is(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam'])
            ->set('shippingMethodId', null)
            ->call('placeOrder')
            ->assertHasErrors(['shippingMethodId'])
            ->assertSee('Choose a delivery option.');

        $this->assertDatabaseCount('orders', 0);
    }

    public static function badContactDetails(): array
    {
        return [
            'email without a domain' => ['email', 'amina@', 'The email field must be a valid email address.'],
            'phone with letters' => ['phone', 'call me', 'Enter a valid phone number, like +255 712 345 678.'],
            'phone too short' => ['phone', '12345', 'Enter a valid phone number, like +255 712 345 678.'],
            'region not in the list' => ['region', 'Atlantis', 'Choose your region from the list.'],
            'notes too long' => ['notes', str_repeat('a', 501), 'The notes field must not be greater than 500 characters.'],
        ];
    }

    #[DataProvider('badContactDetails')]
    public function test_rejects_bad_details_with_a_clear_message(string $field, string $value, string $message): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam'])
            ->set($field, $value)
            ->call('placeOrder')
            ->assertHasErrors([$field])
            ->assertSee($message);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_guest_can_place_a_cash_on_delivery_order(): void
    {
        $zone = $this->darZone();
        $variant = $this->variant(price: 30000, stock: 10, product: ['name' => 'Forest Honey']);
        $cart = $this->cartFor(null, [[$variant, 2]]);

        $checkout = $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam', 'notes' => 'Ring twice']);
        $checkout->call('placeOrder');

        $order = Order::sole();
        $checkout->assertRedirect(route('orders.confirmation', $order));
        $this->assertNull($order->user_id);
        $this->assertSame('amina@example.com', $order->customer_email);
        $this->assertSame(60000, $order->subtotal);
        $this->assertSame(5000, $order->shipping_total);
        $this->assertSame(65000, $order->total);
        $this->assertSame('Ring twice', $order->notes);
        $this->assertSame($zone->methods()->where('name', 'Standard delivery')->value('name'), $order->shipping_method_name);
        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertModelMissing($cart);
    }

    public function test_a_signed_in_shopper_places_an_order_on_their_account_and_saves_the_address(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 1]]);

        $checkout = $this->fillIn(Livewire::actingAs($user)->test(Checkout::class), self::CONTACT + ['region' => 'Dar es Salaam']);
        $checkout->call('placeOrder');

        $order = Order::sole();
        $checkout->assertRedirect(route('orders.confirmation', $order));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('Plot 12, Mikocheni B', $user->addresses()->sole()->line1);
    }

    public function test_using_a_saved_address_does_not_save_a_duplicate(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        Address::factory()->for($user)->create(['line1' => 'Plot 9, Msasani', 'region' => 'Dar es Salaam', 'city' => 'Dar es Salaam', 'is_default' => true]);
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(Checkout::class)->call('placeOrder');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('addresses', 1);
    }

    public function test_choosing_a_saved_address_fills_the_form(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        $first = Address::factory()->for($user)->create(['line1' => 'Plot 9, Msasani', 'city' => 'Dar es Salaam', 'region' => 'Dar es Salaam', 'is_default' => true]);
        $second = Address::factory()->for($user)->create(['line1' => 'Kariakoo Market', 'city' => 'Dar es Salaam', 'region' => 'Dar es Salaam']);
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(Checkout::class)
            ->assertSet('line1', 'Plot 9, Msasani')
            ->set('addressId', $second->id)
            ->assertSet('line1', 'Kariakoo Market')
            ->assertSet('addressId', $second->id);

        $this->assertNotSame($first->id, $second->id);
    }

    public function test_cannot_load_another_customers_address(): void
    {
        $user = User::factory()->create();
        $strangers = Address::factory()->create(['line1' => 'Secret Street 1']);
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(Checkout::class)
            ->set('addressId', $strangers->id)
            ->assertSet('line1', '')
            ->assertDontSee('Secret Street 1');
    }

    public function test_a_hostile_payment_method_is_rejected(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam'])
            ->set('paymentMethod', 'card')
            ->call('placeOrder')
            ->assertHasErrors(['paymentMethod']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_delivery_method_from_another_zone_is_rejected_at_the_server(): void
    {
        $dar = $this->darZone();
        $this->restZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);
        $expressInDar = $dar->methods()->where('name', 'Express delivery')->value('id');

        $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Arusha', 'city' => 'Arusha'])
            ->set('shippingMethodId', $expressInDar)
            ->call('placeOrder')
            ->assertSee("That delivery option isn't available for Arusha. Please choose another.");

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_stays_on_the_page_and_explains_when_the_cart_changed_underneath_the_shopper(): void
    {
        $this->darZone();
        $variant = $this->variant(stock: 5, product: ['name' => 'Fading Honey']);
        $other = $this->variant(product: ['name' => 'Steady Honey']);
        $cart = $this->cartFor(null, [[$variant, 2], [$other, 1]]);
        $checkout = $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam']);
        $variant->update(['stock' => 0]);
        $this->app->forgetScopedInstances();

        $checkout->call('placeOrder')
            ->assertNoRedirect()
            ->assertSee('Some items in your cart changed. Please review your order and try again.')
            ->assertSee('Fading Honey')
            ->assertSee('was removed from your cart')
            ->assertSee('Steady Honey');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_goes_back_to_the_cart_when_nothing_is_left_after_the_changes(): void
    {
        $this->darZone();
        $variant = $this->variant(stock: 5);
        $cart = $this->cartFor(null, [[$variant, 2]]);
        $checkout = $this->fillIn($this->guestCheckout($cart), self::CONTACT + ['region' => 'Dar es Salaam']);
        $variant->update(['stock' => 0]);
        $this->app->forgetScopedInstances();

        $checkout->call('placeOrder')->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_slows_down_a_shopper_who_submits_over_and_over(): void
    {
        $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);
        $checkout = $this->guestCheckout($cart);

        foreach (range(1, 10) as $attempt) {
            $checkout->call('placeOrder');
        }

        $checkout->call('placeOrder')
            ->assertSee('Too many attempts. Please wait a minute and try again.');

        $this->travel(61)->seconds();

        $checkout->call('placeOrder')->assertDontSee('Too many attempts.');
    }

    public function test_the_order_summary_lists_each_line(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(price: 30000, product: ['name' => 'Forest Honey']), 2]]);

        $this->guestCheckout($cart)
            ->assertSee('Forest Honey')
            ->assertSee('× 2')
            ->assertSee('TSh 60,000');
    }

    public function test_offers_cash_on_delivery_as_the_only_payment_option(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->guestCheckout($cart)
            ->assertSet('paymentMethod', 'cod')
            ->assertSee('Cash on delivery')
            ->assertSee('Pay in cash when your order arrives.');
    }
}
