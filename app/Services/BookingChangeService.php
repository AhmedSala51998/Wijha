<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class BookingChangeService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightsService $flightsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
    ) {}

    public function bindChangePlan(array &$plan, int $id): void
    {
        $b = $this->changeableFlight($id);
        $snapshot = json_decode($b['flight_details'], true);
        $plan['travelers'] = $snapshot['travelers'];
        $plan['change_booking'] = $id;
        $plan['change_user'] = (int) $b['user_id'];
        $plan['change_fingerprint'] = $this->changeFingerprint($b);
    }

    public function changeFingerprint(array $b): string
    {
        return hash(
            'sha256',
            $b['flight_details'].'|'.$b['total'].'|'.$b['travel_date']
                .'|'
                .$b['status']
        );
    }

    public function changeableFlight(int $id): array
    {
        $b = $this->travelBookingService->ownedBooking($id);
        if (! $b || $b['kind'] !== 'flight'
            || ! $this->bookingLifecycleService->bookingServiceEligible($b)) {
            throw new \DomainException(
                $this->bookingLifecycleService->text('travel.this_booking_cannot_be_changed')
            );
        }

        return $b;
    }

    public function replacementQuote(array $b, array $plan): array
    {
        if ((int) ($plan['change_booking'] ?? 0) !== (int) $b['id']
            || (int) ($plan['change_user'] ?? 0) !== (int) $b['user_id']
            || ! hash_equals(
                $this->changeFingerprint($b),
                (string) ($plan['change_fingerprint'] ?? '')
            )) {
            throw new \DomainException(
                $this->bookingLifecycleService->text('travel.the_booking_changed_start_a_new_replacement_search')
            );
        }
        $original = json_decode($b['flight_details'], true);
        if ($plan['travelers'] !== $original['travelers']) {
            throw new \DomainException('بيانات المسافرين لا تطابق الحجز.');
        }
        $this->flightPlansService->validateFlightPlan($plan);
        $this->validateChangedPassengers($b, $plan);
        $needs = [];
        $seatCount = $plan['travelers']['adults'] + $plan['travelers']['children'];
        foreach ($plan['selected'] as $s) {
            if (! isset($this->flightsService->flightFares($this->travelBookingService->offer((int) $s['offer_id']), $s['date'])[$s['fare']])) {
                throw new \DomainException('فئة التذكرة غير متاحة.');
            }
            $key = $s['offer_id'].'|'.$s['date'];
            $needs[$key] = ($needs[$key] ?? 0) + $seatCount;
        }
        foreach ($needs as $key => $count) {
            [$oid, $day] = explode('|', $key);

            $q = $this->connection->table('booking_flight_legs')
                ->selectRaw('COALESCE(SUM(seat_count),0)')
                ->where('booking_id', $b['id'])
                ->where('offer_id', $oid)
                ->where('travel_date', $day)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ($this->travelBookingService->remainingSeats($this->travelBookingService->offer((int) $oid),
                $day) + (int) (array_values($q->first(null, []))[0] ?? false) < $count) {
                throw new \DomainException(
                    $this->bookingLifecycleService->text('travel.the_replacement_flight_has_insufficient_seats')
                );
            }
        }
        // Reprice optional extras from their quantities/codes, never from client totals.
        $bags = $meals = [];
        foreach ($plan['extra_baggage'] ?? [] as $n => $rows) {
            foreach ($rows as $row) {
                $bags[$n][$row['passenger_index']] = ['bags' => $row['bags'], 'kilos' => $row['kilos']];
            }
        }
        foreach ($plan['meals'] ?? [] as $n => $rows) {
            foreach ($rows as $row) {
                $meals[$n][$row['segment_index']][$row['passenger_index']] = $row['code'];
            }
        }
        $plan['extra_baggage'] = $this->pricingBaggageService->baggageSelection($plan, $bags);
        $plan['meals'] = $this->flightMealsService->mealSelection($plan, $meals);
        $fee = $this->bookingLifecycleService->serviceSetting('change_fee');
        $total = round($this->flightPlansService->flightPlanTotal($plan) + $fee, 2);

        return [
            'total' => $total,
            'fee' => $fee,
            'refund' => max(0, round((float) $b['total'] - $total, 2)),
            'date' => $plan['selected'][0]['date'],
            'end' => count($plan['selected']) > 1 ? $plan['selected'][count($plan['selected']) - 1]['date'] :
                null,
            'snapshot' => $this->flightPlansService->flightSnapshot($plan),
            'replacement_plan' => $plan,
        ];
    }

    public function validateChangedPassengers(array $b, array $plan): void
    {
        $first = $plan['selected'][0]['date'];
        $last = $plan['selected'][count($plan['selected']) - 1]['date'];

        $q = $this->connection->table('passengers')
            ->select('birth_date', 'passport_expiry')
            ->where('booking_id', $b['id'])
            ->orderByRaw('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rows = $q->all();
        $travelers = $plan['travelers'];
        if (count($rows) !== $travelers['adults'] + $travelers['children'] + $travelers['infants']) {
            throw new \DomainException(
                $this->bookingLifecycleService->text('travel.passenger_details_are_incomplete')
            );
        }
        foreach ($rows as $n => $row) {
            if (! $this->siteContextService->validDate((string) $row['birth_date'])
                || ! $this->siteContextService->validDate((string) $row['passport_expiry'])
                || $row['passport_expiry'] <= $last) {
                throw new \DomainException(
                    $this->bookingLifecycleService->text('travel.passport_validity_does_not_cover_the_new_travel_date')
                );
            }
            $age = (new \DateTimeImmutable($row['birth_date']))->diff(new \DateTimeImmutable($first))->y;
            $category = $n < $travelers['adults'] ? 'adult' : ($n < $travelers['adults'] + $travelers['children'] ? 'child' : 'infant');
            if ($category === 'adult' && $age < 12
                || $category === 'child' && ($age < 2 || $age >= 12)
                || $category === 'infant' && $age >= 2) {
                throw new \DomainException(
                    $this->bookingLifecycleService->text(
                        ('travel.passenger_age_no_longer_matches_the_booked_category_on_the_new_date_c'
                            .'ontact_support')
                    )
                );
            }
        }
    }
}
