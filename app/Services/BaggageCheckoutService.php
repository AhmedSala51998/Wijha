<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;

#[Scoped]
final class BaggageCheckoutService
{
    public function __construct(
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly Factory $views,
    ) {}

    public function baggageCheckout(array $plan): string
    {
        $base = $this->flightPlansService->flightPlanTotal(array_diff_key($plan, ['extra_baggage' => true]));
        $eligible = $plan['travelers']['adults'] + $plan['travelers']['children'];
        $viewData = [];
        $viewData['extra-baggage'] = ['base' => $base ?? null];
        foreach ($plan['selected'] as $n => $leg) {
            $legViewIndex1 = ($legViewIndex1 ?? -1) + 1;
            $o = $this->travelBookingService->offer((int) $leg['offer_id']);
            $r = $this->pricingBaggageService->baggageRates((int) $o['id']);
            $selected = [];
            foreach ($plan['extra_baggage'][$n] ?? [] as $row) {
                $selected[$row['passenger_index']] = $row;
            }
            $viewData['leg-rows1'][$legViewIndex1]['box'] = [
                'n' => $n ?? null,
                'o' => $o ?? null,
                'leg' => $leg ?? null,
                'r' => $r ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
            for ($i = 0; $i < $eligible; $i++) {
                $itemViewIndex2 = ($itemViewIndex2 ?? -1) + 1;
                foreach (['bags' => 'حقائب إضافية', 'kilos' => 'كيلوجرامات إضافية'] as $field => $label) {
                    $labelViewIndex3 = ($labelViewIndex3 ?? -1) + 1;
                    $max = (int) $r[$field === 'bags' ? 'max_bags' : 'max_kilos'];
                    $rate = $r[$field === 'bags' ? 'bag_price' : 'kg_price'];
                    $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['label-rows3'][$labelViewIndex3]['label'] = [
                            'i' => $i ?? null,
                            'label' => $label ?? null,
                            'n' => $n ?? null,
                            'field' => $field ?? null,
                            'rate' => $rate ?? null,
                        ];
                    for ($qty = 0; $qty <= $max; $qty++) {
                        $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['label-rows3'][$labelViewIndex3]['item-rows4'][] = [
                                'qty' => $qty ?? null,
                                'selected' => $selected ?? null,
                                'i' => $i ?? null,
                                'field' => $field ?? null,
                            ];
                    }
                    $viewData['leg-rows1'][$legViewIndex1]['item-rows2'][$itemViewIndex2]['label-rows3'][$labelViewIndex3]['content'] = true;
                }
            }
            $viewData['leg-rows1'][$legViewIndex1]['content-2'] = true;
        }

        return $this->views->make(
            'site.baggage-checkout.baggage-checkout.strong',
            ['bodySections' => $viewData ?? [], 'base' => $base ?? null]
        )->render();
    }
}
