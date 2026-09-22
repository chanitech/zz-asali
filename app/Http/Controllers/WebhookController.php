<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ProcessGatewayEvent;
use App\Exceptions\InvalidWebhookException;
use App\Payments\GatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class WebhookController extends Controller
{
    /**
     * Receives a payment provider's notification. Unauthenticated calls are refused; anything that
     * authenticates gets a 200 so the provider stops retrying, whether or not we acted on it.
     */
    public function __invoke(Request $request, string $gateway, GatewayManager $gateways, ProcessGatewayEvent $events): JsonResponse
    {
        try {
            $provider = $gateways->gateway($gateway);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        abort_unless($provider->isAvailable(), 404);

        try {
            $event = $provider->parseWebhook($request);
        } catch (InvalidWebhookException) {
            return response()->json(['error' => 'Invalid webhook.'], 401);
        }

        return response()->json(['status' => $events->handle($gateway, $event)->value]);
    }
}
