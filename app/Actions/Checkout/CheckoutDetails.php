<?php

namespace App\Actions\Checkout;

use App\Enums\PaymentMethod;

/**
 * What the shopper entered at checkout, after validation.
 */
readonly class CheckoutDetails
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
        public string $line1,
        public ?string $line2,
        public string $city,
        public string $region,
        public ?string $postalCode,
        public int $shippingMethodId,
        public PaymentMethod $paymentMethod,
        public ?string $notes = null,
        public bool $saveAddress = false,
    ) {}

    /**
     * The address as stored on the order.
     *
     * @return array<string, string|null>
     */
    public function shippingAddress(): array
    {
        return [
            'recipient_name' => $this->name,
            'phone' => $this->phone,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'region' => $this->region,
            'postal_code' => $this->postalCode,
            'country' => 'TZ',
        ];
    }
}
