<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class BookingSupplierResolverService
{
    public function __construct(private readonly FlightsService $flightsService) {}

    public function resolve(array $booking): string
    {
        $snapshot = json_decode((string) ($booking['booking_flight_details'] ?? $booking['flight_details'] ?? ''), true);
        $snapshot = is_array($snapshot) ? $snapshot : [];
        $meta = json_decode((string) ($booking['offer_flight_details'] ?? ''), true);
        $meta = is_array($meta) ? $meta : [];
        $savedSupplier = trim((string) ($snapshot['supplier_name'] ?? ''));
        if ($savedSupplier !== '') {
            return $savedSupplier;
        }

        $kind = (string) ($booking['kind'] ?? $booking['offer_kind'] ?? '');
        if ($kind === 'flight') {
            $airlines = $this->flightsService->flightAirlines();
            foreach ([$snapshot, $meta] as $source) {
                $name = $this->nestedString($source, [
                    'airline_name', 'carrier_name', 'supplier_name', 'provider_name', 'company_name',
                ]);
                if ($name !== '') {
                    return $name;
                }
            }
            foreach ([$snapshot, $meta] as $source) {
                $code = strtoupper($this->nestedString($source, ['airline_code', 'carrier_code']));
                if ($code !== '' && isset($airlines[$code]['name'])) {
                    return trim((string) $airlines[$code]['name']);
                }
                foreach (['airline', 'carrier', 'provider'] as $key) {
                    $candidate = $this->nestedString($source, [$key]);
                    if ($candidate === '') {
                        continue;
                    }
                    $normalizedCode = strtoupper($candidate);
                    if (isset($airlines[$normalizedCode]['name'])) {
                        return trim((string) $airlines[$normalizedCode]['name']);
                    }
                    if (! preg_match('/^[A-Z0-9]{2,3}$/D', $normalizedCode)) {
                        return $candidate;
                    }
                }
            }

            return '';
        }

        $hotel = is_array($snapshot['hotel'] ?? null) ? $snapshot['hotel'] : [];
        $property = is_array($hotel['property'] ?? null) ? $hotel['property'] : [];
        $propertyDetails = $property['details'] ?? [];
        if (is_string($propertyDetails)) {
            $propertyDetails = json_decode($propertyDetails, true) ?: [];
        }
        $propertyDetails = is_array($propertyDetails) ? $propertyDetails : [];

        return trim((string) ($hotel['supplier_name'] ?? $hotel['hotel_name'] ??
            $property['supplier_name'] ?? $property['hotel_name'] ?? $propertyDetails['supplier_name'] ??
            $propertyDetails['hotel_name'] ?? $meta['supplier_name'] ?? $meta['hotel_name'] ??
            $booking['title'] ?? ''));
    }

    /** Find a named value in legacy and current nested booking snapshots. */
    private function nestedString(array $source, array $keys, int $depth = 0): string
    {
        if ($depth > 8) {
            return '';
        }
        foreach ($keys as $key) {
            $value = $source[$key] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        foreach ($source as $value) {
            if (is_array($value)) {
                $found = $this->nestedString($value, $keys, $depth + 1);
                if ($found !== '') {
                    return $found;
                }
            }
        }

        return '';
    }
}
