<?php

namespace App\Data\Integrations\Payments;

final readonly class PaymentNotification
{
    public function __construct(
        public string $providerEventId,
        public string $providerReference,
        public string $status,
        public string $amount,
        public string $currency,
        public ?string $method = null,
        public ?string $cardLastFour = null,
    ) {}
}
