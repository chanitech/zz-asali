<?php

namespace Tests\Feature\Policies;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_may_view_their_order(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create();

        $this->assertTrue($user->can('view', $order));
    }

    public function test_another_customer_gets_a_not_found_response_not_a_403(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = Order::factory()->for($owner)->create();

        $response = $stranger->can('view', $order);

        $this->assertFalse($response);
        $this->assertSame(404, Gate::forUser($stranger)->inspect('view', $order)->status());
    }

    public function test_a_guest_order_cannot_be_viewed_through_the_account_policy(): void
    {
        $order = Order::factory()->guest()->create();
        $user = User::factory()->create();

        $this->assertFalse($user->can('view', $order));
    }

    public static function cancellableStates(): array
    {
        return [
            'pending and unpaid' => [OrderStatus::Pending, PaymentStatus::Unpaid, true],
            'pending but paid' => [OrderStatus::Pending, PaymentStatus::Paid, false],
            'processing' => [OrderStatus::Processing, PaymentStatus::Unpaid, false],
            'shipped' => [OrderStatus::Shipped, PaymentStatus::Paid, false],
            'delivered' => [OrderStatus::Delivered, PaymentStatus::Paid, false],
            'cancelled' => [OrderStatus::Cancelled, PaymentStatus::Unpaid, false],
        ];
    }

    #[DataProvider('cancellableStates')]
    public function test_the_owner_can_cancel_only_while_pending_and_unpaid(OrderStatus $status, PaymentStatus $paymentStatus, bool $expected): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create(['status' => $status, 'payment_status' => $paymentStatus]);

        $this->assertSame($expected, $user->can('cancel', $order));
    }

    public function test_another_customer_cannot_cancel_someone_elses_order(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = Order::factory()->for($owner)->create(['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Unpaid]);

        $this->assertFalse($stranger->can('cancel', $order));
    }
}
