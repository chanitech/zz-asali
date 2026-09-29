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

    /*
    |--------------------------------------------------------------------------
    | Storefront language
    |--------------------------------------------------------------------------
    |
    | Language a first-time visitor sees, until they pick one. The admin's
    | Settings page overrides this. Must be a key of config('app.locales').
    |
    */

    'default_locale' => env('SHOP_DEFAULT_LOCALE', 'sw'),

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
    | Cart
    |--------------------------------------------------------------------------
    */

    'max_line_quantity' => 99,

    'cart_cookie_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Delivery regions
    |--------------------------------------------------------------------------
    |
    | Regions offered in the checkout address form. Shipping zones list the
    | regions they cover by these same names.
    |
    */

    'regions' => [
        'Arusha', 'Dar es Salaam', 'Dodoma', 'Geita', 'Iringa', 'Kagera', 'Katavi', 'Kigoma',
        'Kilimanjaro', 'Lindi', 'Manyara', 'Mara', 'Mbeya', 'Morogoro', 'Mtwara', 'Mwanza',
        'Njombe', 'Pemba North', 'Pemba South', 'Pwani', 'Rukwa', 'Ruvuma', 'Shinyanga', 'Simiyu',
        'Singida', 'Songwe', 'Tabora', 'Tanga', 'Unguja North', 'Unguja South', 'Zanzibar Urban West',
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    */

    'whatsapp_number' => env('SHOP_WHATSAPP_NUMBER', '255700000000'),

];
