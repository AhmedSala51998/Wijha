<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

#[Scoped]
final class PricingBaggageService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly Factory $views,
    ) {}

    public function baggageDescription(array $rows): string
    {
        if (! $rows) {
            return '';
        }
        $viewData = [];
        $viewData['booked-flight-facts'] = true;
        foreach ($rows as $row) {
            $viewData['row-rows1'][] = [
                'row' => $row ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }

        return $this->views->make(
            'shared.pricing-baggage.baggage-description.content-2',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function baggageRates(int $offerId): array
    {

        $q = $this->connection->table('baggage_rates')
            ->whereRaw('offer_id IN (0,?)', [$offerId])
            ->orderByRaw('offer_id DESC')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $r = $q->first(null, false);
        if (! $r) {
            throw new \DomainException('أسعار الأمتعة غير مكتملة.');
        }

        return $r;
    }

    public function baggageSelection(array $plan, array $posted): array
    {
        $result = [];
        $eligible = (int) $plan['travelers']['adults'] + (int) $plan['travelers']['children'];
        // Only integer quantities are accepted; rates and totals always come from the database.
        foreach ($posted as $n => $rows) {
            if (! ctype_digit((string) $n) || ! isset($plan['selected'][(int) $n])
                || ! is_array($rows)) {
                throw new \DomainException('اختيار أمتعة غير صحيح.');
            }
            foreach ($rows as $person => $values) {
                if (! ctype_digit((string) $person) || (int) $person >= $eligible
                    || ! is_array($values)) {
                    throw new \DomainException('الأمتعة الإضافية متاحة للبالغين والأطفال فقط.');
                }
            }
        }
        foreach ($plan['selected'] as $n => $leg) {
            $rates = $this->baggageRates((int) $leg['offer_id']);
            $result[$n] = [];
            for ($i = 0; $i < $eligible; $i++) {
                $row = $posted[$n][$i] ?? [];
                $bags = $row['bags'] ?? '0';
                $kilos = $row['kilos'] ?? '0';
                if (! is_scalar($bags) || ! is_scalar($kilos) || ! ctype_digit((string) $bags)
                    || ! ctype_digit((string) $kilos)
                    || (int) $bags > (int) $rates['max_bags']
                    || (int) $kilos > (int) $rates['max_kilos']) {
                    throw new \DomainException(
                        'كمية الأمتعة تتجاوز الحد المتاح للرحلة '
                            .($n + 1)
                            .'، المسافر '
                            .($i + 1)
                            .'.'
                    );
                }
                if ((int) $bags === 0 && (int) $kilos === 0) {
                    continue;
                }
                $result[$n][] = [
                    'passenger_index' => $i,
                    'bags' => (int) $bags,
                    'kilos' => (int) $kilos,
                    'bag_weight' => (int) $rates['bag_weight'],
                    'bag_price' => (float) $rates['bag_price'],
                    'kg_price' => (float) $rates['kg_price'],
                    'total' => round(
                        (int) $bags * (float) $rates['bag_price'] + (int) $kilos * (float) $rates['kg_price'],
                        2
                    ),
                ];
            }
        }

        return $result;
    }

    public function baggageTotal(array $plan): float
    {
        $total = 0;
        foreach ($plan['extra_baggage'] ?? [] as $rows) {
            foreach ($rows as $row) {
                $total += (float) $row['total'];
            }
        }

        return round($total, 2);
    }

    public function defaultFlightFares(): array
    {
        static $rows = null;

        return $rows ??= $this->connection->table('default_fares')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
    }

    public function pricingReady(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $this->connection->table('pricing_rules')
                ->select('id')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            return $ready = true;
        } catch (QueryException $e) {
            if ($e->getCode() === '42S02') {
                return $ready = false;
            }
            throw $e;
        }
    }

    public function pricingRules(): array
    {
        static $rules = null;
        if ($rules !== null) {
            return $rules;
        }
        if (! $this->pricingReady()) {
            throw new \DomainException('استورد database/migrate_pricing_baggage.sql لتفعيل تسعير الرحلات.');
        }
        $r = $this->connection->table('pricing_rules')
            ->where('id', 1)
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->first(null, false);
        if (! $r) {
            throw new \DomainException('إعدادات التسعير غير مكتملة.');
        }

        return $rules = $r;
    }
}
