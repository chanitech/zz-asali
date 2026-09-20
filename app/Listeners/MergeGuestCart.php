<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cookie;

/**
 * When a guest signs in, whatever they had in their cart follows them into their account.
 */
class MergeGuestCart
{
    public function __construct(private readonly CartService $cart) {}

    public function handle(Login $event): void
    {
        $token = request()->cookie(CartService::COOKIE);

        if (! is_string($token) || $token === '' || ! $event->user instanceof User) {
            return;
        }

        $this->cart->mergeGuestCart($event->user, $token);

        Cookie::queue(Cookie::forget(CartService::COOKIE));
    }
}
