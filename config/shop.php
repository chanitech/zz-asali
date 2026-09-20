<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | All money is stored as integers in the currency's smallest unit
    | (TZS has no minor unit, USD uses cents). "decimals" tells the Money
    | helper how many of the stored digits are fractional.
    |
    */

    'currency' => env('SHOP_CURRENCY', 'TZS'),

    'currencies' => [
        'TZS' => ['symbol' => 'TSh', 'decimals' => 0],
        'KES' => ['symbol' => 'KSh', 'decimals' => 2],
        'UGX' => ['symbol' => 'USh', 'decimals' => 0],
        'USD' => ['symbol' => '$', 'decimals' => 2],
        'EUR' => ['symbol' => '€', 'decimals' => 2],
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders and stock
    |--------------------------------------------------------------------------
    */

    'order_number_prefix' => env('SHOP_ORDER_PREFIX', 'GH'),

    // Minutes an unpaid online order holds its stock before it is expired.
    'unpaid_order_expiry_minutes' => (int) env('SHOP_UNPAID_EXPIRY_MINUTES', 30),

    'default_low_stock_threshold' => 5,

    // Tax rate in percent, applied to the discounted subtotal. 0 disables tax.
    'tax_rate' => (float) env('SHOP_TAX_RATE', 0),

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    */

    'whatsapp_number' => env('SHOP_WHATSAPP_NUMBER', '255700000000'),

];
