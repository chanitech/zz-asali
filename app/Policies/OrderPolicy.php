<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Staff and admins manage orders in the admin panel; nobody creates or deletes one by hand.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('orders.manage');
    }

    /**
     * Someone else's order looks exactly like an order that does not exist,
     * unless the viewer is staff working the order queue.
     */
    public function view(User $user, Order $order): Response
    {
        if ($order->user_id === $user->id || $user->can('orders.manage')) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function update(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function delete(): bool
    {
        return false;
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
