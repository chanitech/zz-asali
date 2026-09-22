<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_a_guest_can_download_their_invoice_with_the_order_link(): void
    {
        $order = $this->placedOrder();

        $response = $this->get(route('orders.invoice', $order));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString($order->number, $response->headers->get('content-disposition'));
    }

    public function test_the_owner_can_download_their_invoice_from_the_account_area(): void
    {
        $user = User::factory()->create();
        $order = $this->placedOrder(user: $user);

        $this->actingAs($user)->get(route('account.orders.invoice', $order))->assertOk();
    }

    public function test_another_customer_cannot_reach_the_invoice_via_the_account_route(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = $this->placedOrder(user: $owner);

        $this->actingAs($stranger)->get(route('account.orders.invoice', $order))->assertNotFound();
    }

    public function test_guests_are_sent_to_log_in_for_the_account_route(): void
    {
        $order = $this->placedOrder();

        $this->get(route('account.orders.invoice', $order))->assertRedirect(route('login'));
    }
}
