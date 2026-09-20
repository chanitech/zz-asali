<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderConfirmationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_open_their_order_with_the_link_they_were_given(): void
    {
        $order = Order::factory()->guest()->withItems(2)->create(['customer_name' => 'Amina Juma', 'customer_phone' => '255712345678']);
        $order->update(['shipping_method_name' => 'Standard delivery']);

        $response = $this->get(route('orders.confirmation', $order))->assertOk();

        $response->assertSeeText('Thank you, Amina!')
            ->assertSeeText($order->number)
            ->assertSeeText('255712345678')
            ->assertSeeText('Standard delivery');

        foreach ($order->items as $item) {
            $response->assertSeeText($item->product_name);
        }
    }

    public function test_shows_the_totals(): void
    {
        $order = Order::factory()->guest()->create([
            'subtotal' => 85000, 'discount_total' => 8500, 'shipping_total' => 5000, 'total' => 81500, 'coupon_code' => 'WELCOME10',
        ]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('TSh 85,000')
            ->assertSeeText('Discount (WELCOME10)')
            ->assertSeeText('TSh 8,500')
            ->assertSeeText('TSh 5,000')
            ->assertSeeText('TSh 81,500');
    }

    public function test_tells_a_cash_on_delivery_customer_how_much_to_have_ready(): void
    {
        $order = Order::factory()->guest()->create(['payment_method' => PaymentMethod::CashOnDelivery, 'subtotal' => 30000, 'total' => 35000]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('Cash on delivery. Please have TSh 35,000 ready when your order arrives.');
    }

    public function test_the_page_is_private_and_kept_out_of_search_engines(): void
    {
        $order = Order::factory()->guest()->create();

        $response = $this->get(route('orders.confirmation', $order))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_an_unknown_token_is_a_404(): void
    {
        $this->get('/order/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_the_order_number_alone_does_not_open_an_order(): void
    {
        $order = Order::factory()->guest()->create();

        $this->get('/order/'.$order->number)->assertNotFound();
    }

    public function test_escapes_what_the_customer_typed(): void
    {
        $order = Order::factory()->guest()->create([
            'customer_name' => '<script>alert("name")</script>',
            'notes' => '<img src=x onerror=alert("note")>',
            'shipping_address' => [
                'recipient_name' => '<b>Bold</b>', 'phone' => '1', 'line1' => '<script>alert("street")</script>',
                'line2' => null, 'city' => 'Dar', 'region' => 'Dar es Salaam', 'country' => 'TZ',
            ],
        ]);

        $this->get(route('orders.confirmation', $order))
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<script>alert("street")</script>', false)
            ->assertDontSee('<img src=x onerror', false)
            ->assertDontSee('<b>Bold</b>', false)
            ->assertSee('&lt;script&gt;alert(', false);
    }
}
