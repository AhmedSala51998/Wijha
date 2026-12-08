<?php

namespace App\Data\Integrations\Payments;

final readonly class PaymentCheckoutRequest
{
    public function __construct(
        public int $bookingId,
        public string $bookingReference,
        public string $amount,
        public string $currency,
        public string $method,
        public string $returnUrl,
        public string $webhookUrl,
        public array $customer,
        public array $metadata = [],
    ) {}
}
