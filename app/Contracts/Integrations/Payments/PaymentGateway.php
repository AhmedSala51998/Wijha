<?php

namespace App\Contracts\Integrations\Payments;

use App\Data\Integrations\Payments\PaymentCheckoutRequest;
use App\Data\Integrations\Payments\PaymentCheckoutSession;
use App\Data\Integrations\Payments\PaymentNotification;

/** Provider adapters translate their API to this stable application contract. */
interface PaymentGateway
{
    public function createCheckout(PaymentCheckoutRequest $request): PaymentCheckoutSession;

    /** Verify the provider signature before returning a normalized event. */
    public function verifyWebhook(string $payload, array $headers): PaymentNotification;
}
