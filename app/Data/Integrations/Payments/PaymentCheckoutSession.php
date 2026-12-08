<?php

namespace App\Data\Integrations\Payments;

final readonly class PaymentCheckoutSession
{
    public function __construct(
        public string $providerReference,
        public string $redirectUrl,
        public ?string $expiresAt = null,
    ) {}
}
