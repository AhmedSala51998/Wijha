<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;

#[Scoped]
final class FlightMealsService
{
    public function __construct(
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightsService $flightsService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function adminFlightMeals(array $input, array $previous = []): array
    {
        if (! isset($input['meals_present'])) {
            return $previous;
        }
        $rows = $input['meals'] ?? [];
        if (! is_array($rows) || count($rows) > 12) {
            throw new \DomainException('راجع قائمة الوجبات.');
        }
        $result = [];
        foreach ($rows as $i => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $en = trim((string) ($row['name_en'] ?? ''));
            $price = filter_var($row['price'] ?? '', FILTER_VALIDATE_FLOAT);
            $segment = filter_var($row['segment'] ?? 0, FILTER_VALIDATE_INT);
            if (mb_strlen($name) > 100 || mb_strlen($en) > 100 || $price === false
                || ! is_finite($price)
                || $price < 0
                || $price > 10000
                || $segment === false
                || $segment < 0
                || $segment > 2) {
                throw new \DomainException('راجع اسم الوجبة وسعرها ومرحلتها.');
            }
            $result[] = [
                'code' => 'meal-'.$i,
                'name' => $name,
                'name_en' => $en,
                'price' => round($price, 2),
                'segment' => $segment,
                'available' => ! empty($row['available']),
            ];
        }

        return $result;
    }

    public function bookedMealSummary(array $leg): string
    {
        $viewData = [];
        $viewData['booked-meals'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'flightMealPolicy' => $this->flightMealPolicy(...),
            'leg' => $leg ?? null,
        ];
        foreach ($leg['meals'] ?? [] as $r) {
            $name = $this->siteContextService->currentLanguage() === 'en'
                && ($r['name_en'] ?? '') !== '' ? $r['name_en'] : $r['name'];
            $viewData['r-rows1'][] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'r' => $r ?? null,
                'name' => $name ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }

        return $this->views->make(
            'shared.flight-meals.booked-meal-summary.content-2',
            ['sections' => $viewData ?? []]
        )->render();
    }

    public function flightMealOptions(array $offer): array
    {
        $m = json_decode((string) ($offer['flight_details'] ?? ''), true);

        return is_array($m['meals'] ?? null) ? $m['meals'] : [];
    }

    public function flightMealPolicy(array $fare): string
    {
        $default = 'تفاصيل الوجبات غير محددة لهذه الفئة.';
        if ($this->siteContextService->currentLanguage() === 'en'
            && ! empty($fare['meal_policy_en'])) {
            return $fare['meal_policy_en'];
        }
        $policy = $fare['meal_policy'] ?? $default;
        if ($this->siteContextService->currentLanguage() === 'en'
            && $policy === $default) {
            return 'Meals are not specified for this fare.';
        }

        return $policy;
    }

    public function mealCheckout(array $plan): string
    {
        $viewData = [];
        $viewData['meal-checkout'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        foreach ($plan['selected'] as $n => $leg) {
            $legViewIndex1 = ($legViewIndex1 ?? -1) + 1;
            $o = $this->travelBookingService->offer((int) $leg['offer_id']);
            $options = $this->flightMealOptions($o);
            $fare = $this->flightsService->flightFares($o, $leg['date'])[$leg['fare']];
            $viewData['leg-rows1'][$legViewIndex1]['box'] = [
                'o' => $o ?? null,
                'flightMealPolicy' => $this->flightMealPolicy(...),
                'fare' => $fare ?? null,
            ];
            $segments = max(
                1,
                count($this->flightInfoService->flightInfo($o, $leg['date'])['segments'])
            );
            $count = $plan['travelers']['adults'] + $plan['travelers']['children'];
            for ($segment = 0; $segment < $segments; $segment++) {
                $itemViewIndex2 = ($itemViewIndex2 ?? -1) + 1;
                $available = array_filter(
                    $options,
                    fn ($r) => ! empty($r['available']) && (int) $r['segment'] === $segment
                );
                if (! $available) {
                    continue;
                }
                $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['form-grid'] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'segment' => $segment ?? null,
                ];
                for ($p = 0; $p < $count; $p++) {
                    $itemViewIndex3 = ($itemViewIndex3 ?? -1) + 1;
                    $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['item-rows3'][$itemViewIndex3]['label'] = [
                            'bookingLifecycleService' => $this->bookingLifecycleService,
                            'p' => $p ?? null,
                            'n' => $n ?? null,
                            'segment' => $segment ?? null,
                        ];
                    foreach ($available as $r) {
                        $chosen = false;
                        foreach ($plan['meals'][$n] ?? [] as $saved) {
                            if ($saved['segment_index'] === $segment
                                && $saved['passenger_index'] === $p
                                && $saved['code'] === $r['code']) {
                                $chosen = true;
                            }
                        }
                        $name = $this->siteContextService->currentLanguage() === 'en'
                            && ($r['name_en'] ?? '') !== '' ? $r['name_en'] : $r['name'];
                        $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['item-rows3'][$itemViewIndex3]['r-rows4'][] = [
                                'r' => $r ?? null,
                                'chosen' => $chosen ?? null,
                                'name' => $name ?? null,
                                'travelBookingService' => $this->travelBookingService,
                            ];
                    }
                    $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['item-rows3'][$itemViewIndex3]['content'] = true;
                }
                $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['content-2'] = true;
            }
            $viewData['leg-rows1'][$legViewIndex1]['content-2-2'] = true;
        }

        return $this->views->make('shared.flight-meals.meal-checkout.script', ['sections' => $viewData ?? []])->render();
    }

    public function mealSelection(array $plan, array $input): array
    {
        $result = [];
        $count = $plan['travelers']['adults'] + $plan['travelers']['children'];
        foreach ($input as $n => $segments) {
            if (! ctype_digit((string) $n) || ! isset($plan['selected'][$n])
                || ! is_array($segments)) {
                throw new \DomainException('اختيار الوجبة لا يطابق الرحلة.');
            }
            $o = $this->travelBookingService->offer((int) $plan['selected'][$n]['offer_id']);
            $options = $this->flightMealOptions($o);
            $timeline = $this->flightInfoService->flightInfo($o, $plan['selected'][$n]['date']);
            $segmentCount = max(1, count($timeline['segments']));
            foreach ($segments as $segment => $passengers) {
                if (! ctype_digit((string) $segment) || (int) $segment >= $segmentCount
                    || ! is_array($passengers)) {
                    throw new \DomainException('مرحلة الوجبة غير صحيحة.');
                }
                foreach ($passengers as $p => $code) {
                    if (! ctype_digit((string) $p) || (int) $p >= $count || ! is_string($code)) {
                        throw new \DomainException('اختيار الوجبة لا يطابق المسافر.');
                    }
                    if ($code === '') {
                        continue;
                    }
                    $found = null;
                    foreach ($options as $option) {
                        if ($option['code'] === $code && ! empty($option['available'])
                            && (int) $option['segment'] === (int) $segment) {
                            $found = $option;
                        }
                    }
                    if (! $found) {
                        throw new \DomainException('الوجبة المختارة لم تعد متاحة.');
                    }
                    $result[$n][] = [
                        'passenger_index' => (int) $p,
                        'segment_index' => (int) $segment,
                        'code' => $code,
                        'name' => $found['name'],
                        'name_en' => $found['name_en'] ?? '',
                        'price' => (float) $found['price'],
                    ];
                }
            }
        }

        return $result;
    }

    public function mealTotal(array $plan): float
    {
        $total = 0;
        foreach ($plan['meals'] ?? [] as $rows) {
            foreach ($rows as $row) {
                $total += (float) $row['price'];
            }
        }

        return round($total, 2);
    }
}
