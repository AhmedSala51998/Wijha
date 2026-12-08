<?php

namespace App\Services;

use App\Contracts\Integrations\Flights\FlightSupplier;
use App\Contracts\Integrations\Hotels\HotelSupplier;
use App\Contracts\Integrations\Payments\PaymentGateway;
use Illuminate\Contracts\Container\Container;
use RuntimeException;

/** Resolves opt-in external adapters. A demo driver always resolves to null. */
final class IntegrationAdapters
{
    public function __construct(private readonly Container $container) {}

    public function paymentGateway(): ?PaymentGateway
    {
        return $this->resolve('payments', PaymentGateway::class);
    }

    public function flightSupplier(): ?FlightSupplier
    {
        return $this->resolve('flights', FlightSupplier::class);
    }

    public function hotelSupplier(): ?HotelSupplier
    {
        return $this->resolve('hotels', HotelSupplier::class);
    }

    public function driver(string $domain): string
    {
        return (string) config('integrations.'.$domain.'.driver', 'demo');
    }

    private function resolve(string $domain, string $contract): ?object
    {
        $driver = $this->driver($domain);
        if ($driver === 'demo') {
            return null;
        }

        $adapter = config('integrations.'.$domain.'.adapters.'.$driver);
        if (! is_string($adapter) || $adapter === '') {
            throw new RuntimeException(sprintf(
                'No %s adapter is configured for the [%s] driver.',
                $domain,
                $driver,
            ));
        }

        $instance = $this->container->make($adapter);
        if (! $instance instanceof $contract) {
            throw new RuntimeException(sprintf(
                'The [%s] adapter must implement %s.',
                $adapter,
                $contract,
            ));
        }

        return $instance;
    }
}
