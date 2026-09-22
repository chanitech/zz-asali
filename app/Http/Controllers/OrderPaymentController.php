<?php

namespace App\Http\Controllers;

use App\Actions\Payments\StartPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Payments\GatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderPaymentController extends Controller
{
    /**
     * Pay for an order that is still waiting, or try again after a failed attempt.
     * The unguessable token in the URL is the shopper's credential, as on the confirmation page.
     */
    public function store(Request $request, Order $order, GatewayManager $gateways, StartPayment $payments): RedirectResponse
    {
        $offered = array_map(fn (PaymentMethod $method) => $method->value, array_filter($gateways->enabledMethods(), fn (PaymentMethod $m) => $m->isPrepaid()));

        $method = PaymentMethod::from($request->validate([
            'method' => ['required', Rule::in($offered)],
        ])['method']);

        try {
            $payment = $payments->retry($order, $method);
            $initiation = $payments->initiate($payment);
        } catch (PaymentException $e) {
            return redirect()->route('orders.confirmation', $order)->with('payment_error', $e->getMessage());
        }

        return $initiation->redirectUrl !== null
            ? redirect()->away($initiation->redirectUrl)
            : redirect()->route('orders.confirmation', $order);
    }
}
