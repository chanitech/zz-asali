<?php

namespace App\Http\Controllers;

use App\Actions\Payments\SyncPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderConfirmationController extends Controller
{
    /**
     * The order page. The unguessable token in the URL is what lets a guest open it. When the shopper
     * returns from a payment provider, the provider is asked for the result so the page is up to date
     * even if the webhook has not arrived yet.
     */
    public function show(Request $request, Order $order, SyncPayment $sync, GatewayManager $gateways): Response
    {
        if ($request->boolean('return') && ! $order->isPaid()) {
            $pending = $order->payments()->where('status', PaymentStatus::Pending)->latest('id')->first();

            if ($pending !== null) {
                $sync->handle($pending);
                $order->refresh();
            }
        }

        $order->load('items');
        $payment = $order->payments()->latest('id')->first();

        return response()
            ->view('orders.confirmation', [
                'order' => $order,
                'payment' => $payment,
                'retryMethods' => array_values(array_filter($gateways->enabledMethods(), fn (PaymentMethod $method) => $method->isPrepaid())),
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
