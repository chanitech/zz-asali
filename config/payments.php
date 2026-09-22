<?php

use App\Payments\Gateways\CashOnDeliveryGateway;
use App\Payments\Gateways\FakeGateway;
use App\Payments\Gateways\FlutterwaveGateway;
use App\Payments\Gateways\ManualMobileMoneyGateway;

return [

    /*
    |--------------------------------------------------------------------------
    | Payment methods
    |--------------------------------------------------------------------------
    |
    | Each checkout method can be switched on or off and pointed at a gateway.
    | Mobile money and card share one online gateway, chosen by
    | PAYMENTS_ONLINE_GATEWAY: "flutterwave" in production, "fake" for local
    | development (the fake gateway refuses to run in production).
    |
    */

    'methods' => [
        'cod' => ['enabled' => (bool) env('PAYMENTS_COD', true), 'gateway' => 'cod'],
        'manual_mobile_money' => ['enabled' => (bool) env('PAYMENTS_MANUAL', false), 'gateway' => 'manual'],
        'mobile_money' => ['enabled' => (bool) env('PAYMENTS_ONLINE', false), 'gateway' => env('PAYMENTS_ONLINE_GATEWAY', 'flutterwave')],
        'card' => ['enabled' => (bool) env('PAYMENTS_ONLINE', false), 'gateway' => env('PAYMENTS_ONLINE_GATEWAY', 'flutterwave')],
    ],

    'gateways' => [
        'cod' => CashOnDeliveryGateway::class,
        'manual' => ManualMobileMoneyGateway::class,
        'flutterwave' => FlutterwaveGateway::class,
        'fake' => FakeGateway::class,
    ],

    // Hours a shopper has to send a manual mobile money payment before the order lapses.
    'manual_expiry_hours' => (int) env('PAYMENTS_MANUAL_EXPIRY_HOURS', 24),

    'flutterwave' => [
        'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        // The value set as "Secret hash" in the Flutterwave dashboard's webhook settings.
        'secret_hash' => env('FLUTTERWAVE_SECRET_HASH'),
        'mobile_money_option' => env('FLUTTERWAVE_MOBILE_MONEY_OPTION', 'mobilemoneytanzania'),
    ],

];
