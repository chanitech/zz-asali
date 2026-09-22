<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Someone else's order looks exactly like an order that does not exist.
     */
    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Customers may cancel an order themselves only until it is paid or being prepared.
     */
    public function cancel(User $user, Order $order): Response
    {
        if ($order->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $order->status === OrderStatus::Pending && ! $order->isPaid()
            ? Response::allow()
            : Response::deny('This order can no longer be cancelled here. Please contact us.');
    }
}
