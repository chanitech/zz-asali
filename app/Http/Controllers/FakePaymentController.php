<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ProcessGatewayEvent;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\GatewayEvent;
use App\Payments\Gateways\FakeGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The fake provider's checkout page. Local development only: it 404s wherever the fake gateway is off.
 */
class FakePaymentController extends Controller
{
    public function show(string $reference): View
    {
        $payment = $this->payment($reference);

        return view('payments.fake', ['payment' => $payment, 'order' => $payment->order]);
    }

    public function complete(Request $request, string $reference, ProcessGatewayEvent $events): RedirectResponse
    {
        $payment = $this->payment($reference);
        $outcome = $request->validate(['outcome' => ['required', 'in:paid,failed']])['outcome'];

        $events->handle('fake', new GatewayEvent(
            eventId: 'fake-'.Str::uuid(),
            reference: $payment->reference,
            status: $outcome === 'paid' ? PaymentStatus::Paid : PaymentStatus::Failed,
            amount: $payment->amount,
            currency: $payment->currency,
            providerReference: 'fake-'.Str::random(10),
        ));

        return redirect()->route('orders.confirmation', $payment->order);
    }

    private function payment(string $reference): Payment
    {
        abort_unless((new FakeGateway)->isAvailable(), 404);

        return Payment::query()->with('order')->where('gateway', 'fake')->where('reference', $reference)->firstOrFail();
    }
}
