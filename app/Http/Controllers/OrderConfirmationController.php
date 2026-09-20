<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Response;

class OrderConfirmationController extends Controller
{
    /**
     * The "thank you" page. The unguessable token in the URL is what lets a guest open it.
     */
    public function show(Order $order): Response
    {
        $order->load('items');

        return response()
            ->view('orders.confirmation', ['order' => $order])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
