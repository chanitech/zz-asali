<?php

namespace App\Payments;

use App\Enums\PaymentStatus;

/**
 * A provider's verdict on one payment, already authenticated. Amounts are in minor units.
 */
readonly class GatewayEvent
{
    /**
     * @param  string  $eventId  unique per provider notification, used to ignore replays
     * @param  string  $reference  our payment reference
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $eventId,
        public string $reference,
        public PaymentStatus $status,
        public int $amount,
        public string $currency,
        public ?string $providerReference = null,
        public array $payload = [],
    ) {}

    /** Paid or failed. A pending event carries no news. */
    public function isFinal(): bool
    {
        return in_array($this->status, [PaymentStatus::Paid, PaymentStatus::Failed], true);
    }
}
