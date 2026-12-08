<?php

namespace App\Repositories;

use App\Models\Payment;

final class PaymentRepository
{
    public function __construct(private readonly Payment $payments) {}

    public function recordDemoPayment(int $bookingId, string $method, ?string $lastFour): void
    {
        $this->payments->newQuery()
            ->where('booking_id', $bookingId)
            ->update([
                'status' => 'paid_demo',
                'method' => $method,
                'card_last4' => $lastFour,
                'provider_reference' => 'DEMO-'.bin2hex(random_bytes(6)),
                'paid_at' => $this->payments->getConnection()->raw('NOW()'),
            ]);
    }
}
