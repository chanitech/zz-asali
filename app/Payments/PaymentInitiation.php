<?php

namespace App\Payments;

/**
 * What a gateway hands back when a payment starts: a page to send the shopper to,
 * and/or instructions to show them.
 */
readonly class PaymentInitiation
{
    public function __construct(
        public ?string $redirectUrl = null,
        public ?string $instructions = null,
        public ?string $providerReference = null,
    ) {}
}
