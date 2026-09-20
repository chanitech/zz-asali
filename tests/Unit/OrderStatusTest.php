<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_follows_the_happy_path(): void
    {
        $path = [
            OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Processing,
            OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed,
        ];

        for ($i = 0; $i < count($path) - 1; $i++) {
            $this->assertTrue($path[$i]->canTransitionTo($path[$i + 1]), $path[$i]->value.' → '.$path[$i + 1]->value);
        }
    }

    public function test_cash_on_delivery_can_skip_the_paid_step(): void
    {
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Processing));
    }

    public function test_cannot_skip_forward_or_go_backwards(): void
    {
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Shipped));
        $this->assertFalse(OrderStatus::Shipped->canTransitionTo(OrderStatus::Processing));
        $this->assertFalse(OrderStatus::Completed->canTransitionTo(OrderStatus::Pending));
    }

    public function test_cancelled_and_refunded_are_final(): void
    {
        $this->assertSame([], OrderStatus::Cancelled->allowedTransitions());
        $this->assertSame([], OrderStatus::Refunded->allowedTransitions());
    }

    public function test_shipped_orders_can_no_longer_be_cancelled(): void
    {
        $this->assertFalse(OrderStatus::Shipped->canTransitionTo(OrderStatus::Cancelled));
    }

    public function test_only_cancelled_and_refunded_release_stock(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertSame(
                in_array($status, [OrderStatus::Cancelled, OrderStatus::Refunded], true),
                $status->releasesStock(),
                $status->value,
            );
        }
    }
}
