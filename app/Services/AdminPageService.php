<?php

namespace App\Services;

use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AdminPageService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $adminAccountingControlsService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightsService $flightsService,
        private readonly Factory $views,
    ) {}

    public function offers(): array
    {
        $panels = [];
        $offers = $this->adminToolsService->adminOffers();
        $edit = null;
        $editId = $this->siteContextService->queryId('offers', 'edit');
        $reverseId = $this->siteContextService->queryId('offers', 'reverse');
        if ($editId > 0) {

            $editQuery = $this->connection->table('offers')
                ->where('id', $editId)
                ->limit(1)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $edit = $editQuery->first(null, false) ?: null;
        }
        if (! $edit && $reverseId > 0) {

            $reverseQuery = $this->connection->table('offers')
                ->where('id', $reverseId)
                ->where('kind', 'flight')
                ->limit(1)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $candidate = $reverseQuery->first(null, false);
            if ($candidate) {
                $edit = $candidate;
                $edit['id'] = 0;
                $edit['city_from'] = $candidate['city_to'];
                $edit['city_to'] = $candidate['city_from'];
                $edit['title'] = 'من '.$edit['city_from'].' إلى '.$edit['city_to'];
                $meta = json_decode((string) ($edit['flight_details'] ?? ''), true) ?? [];
                if (isset($meta['from_airport'], $meta['to_airport'])) {
                    [$meta['from_airport'], $meta['to_airport']] = [$meta['to_airport'], $meta['from_airport']];
                }
                foreach (['terminal_name', 'terminal_number'] as $terminalField) {
                    [$meta['from_'.$terminalField], $meta['to_'.$terminalField]] =
                        [$meta['to_'.$terminalField] ?? '', $meta['from_'.$terminalField] ?? ''];
                }
                if (! empty($meta['segments'])) {
                    $meta['segments'] = array_reverse($meta['segments']);
                    foreach ($meta['segments'] as &$segment) {
                        [$segment['from'], $segment['to']] = [$segment['to'], $segment['from']];
                    }
                    unset($segment);
                    foreach ($meta['segments'] as $i => &$segment) {
                        $segment['layover_minutes'] = $i < count($meta['segments']) - 1 ? 120 : 0;
                    }
                    unset($segment);
                }
                unset($meta['flight_number']);
                $edit['flight_details'] = json_encode($meta, JSON_UNESCAPED_UNICODE);
            }
        }
        $responseData = [];
        $responseData['checkout-grid'] = [
            'edit' => $edit ?? null,
            'siteContextService' => $this->siteContextService,
        ];
        $meta = json_decode((string) ($edit['flight_details'] ?? ''), true) ?? [];
        $defaults = $this->flightInfoService->flightInfo(
            $edit ?? [
                'id' => 1,
                'city_from' => 'الرياض',
                'city_to' => 'دبي',
                'description' => '',
                'aircraft_label' => '',
            ],
            date('Y-m-d')
        );
        $responseData['label'] = true;
        foreach ($this->flightsService->flightAirlines() as $code => $airline) {
            $responseData['airline-rows1'][] = [
                'code' => $code ?? null,
                'meta' => $meta ?? null,
                'defaults' => $defaults ?? null,
                'airline' => $airline ?? null,
            ];
        }
        $responseData['label-2'] = [
            'meta' => $meta ?? null,
            'defaults' => $defaults ?? null,
            'isEdit' => ! empty($edit['id']),
            'schedule' => $meta['schedule'] ?? [],
            'scheduleType' => $meta['schedule']['type'] ?? (! empty($edit['id']) ? 'recurring' : 'single'),
            'scheduleWeekdays' => array_map('intval', $meta['schedule']['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7]),
        ];
        $fareOffer = $edit ?? ['price' => 500, 'id' => 1, 'kind' => 'flight'];
        foreach ($this->flightsService->flightFares($fareOffer, date('Y-m-d')) as $key => $fare) {
            $fareViewIndex2 = ($fareViewIndex2 ?? -1) + 1;
            $responseData['fare-rows2'][$fareViewIndex2]['form-grid'] = [
                'fare' => $fare ?? null,
                'key' => $key ?? null,
                'travelBookingService' => $this->travelBookingService,
                'meta' => $meta ?? null,
                'fareOffer' => $fareOffer ?? null,
            ];
            foreach ([
                'cabin_bag' => 'وزن حقيبة المقصورة (كجم)',
                'checked_bag' => 'وزن أمتعة السفر (كجم)',
            ] as $field => $label) {
                $responseData['fare-rows2'][$fareViewIndex2]['label-rows3'][] = [
                    'label' => $label ?? null,
                    'key' => $key ?? null,
                    'field' => $field ?? null,
                    'fare' => $fare ?? null,
                ];
            }
            foreach ([
                'cancel' => 'سياسة الإلغاء',
                'change' => 'تغيير التاريخ',
                'seat' => 'اختيار المقعد',
            ] as $field => $label) {
                $responseData['fare-rows2'][$fareViewIndex2]['label-rows4'][] = [
                    'label' => $label ?? null,
                    'key' => $key ?? null,
                    'field' => $field ?? null,
                    'fare' => $fare ?? null,
                ];
            }
            $responseData['fare-rows2'][$fareViewIndex2]['content'] = true;
        }
        $responseData['content-2'] = ['value' => "\n"];
        $responseData['time-zones'] = \DateTimeZone::listIdentifiers();
        foreach (['from' => 'المغادرة', 'to' => 'الوصول'] as $side => $label) {
            $labelViewIndex5 = ($labelViewIndex5 ?? -1) + 1;
            $airport = $meta[$side.'_airport'] ?? $defaults[$side];
            $responseData['label-rows5'][$labelViewIndex5]['form-grid-2'] = [
                'label' => $label ?? null,
                'side' => $side ?? null,
                'airport' => $airport ?? null,
                'meta' => $meta ?? null,
            ];
            $responseData['label-rows5'][$labelViewIndex5]['content-2-2'] = true;
        }
        $responseData['connection-editor'] = true;
        for ($i = 0; $i < 3; $i++) {
            $itemViewIndex7 = ($itemViewIndex7 ?? -1) + 1;
            $segment = $meta['segments'][$i] ?? [];
            $responseData['item-rows7'][$itemViewIndex7]['form-grid-3'] = ['i' => $i ??
            null];
            foreach ($this->flightsService->flightAirlines() as $code => $airline) {
                $responseData['item-rows7'][$itemViewIndex7]['airline-rows8'][] = [
                    'code' => $code ?? null,
                    'segment' => $segment ?? null,
                    'defaults' => $defaults ?? null,
                    'airline' => $airline ?? null,
                ];
            }
            $responseData['item-rows7'][$itemViewIndex7]['label-5'] = [
                'segment' => $segment ?? null,
                'defaults' => $defaults ?? null,
                'i' => $i ?? null,
                'meta' => $meta ?? null,
            ];
            if ($i < 2) {
                $airport = $segment['to'] ?? $this->flightConnectionsService->flightAirportByCode($meta['stop_airport'] ?? 'RUH');
                $responseData['item-rows7'][$itemViewIndex7]['form-grid-4'] = ['i' => $i ?? null, 'airport' => $airport ?? null];
                $responseData['item-rows7'][$itemViewIndex7]['label-6'] = ['segment' => $segment ?? null, 'meta' => $meta ?? null];
            }
        }
        $responseData['script'] = true;
        $responseData['connection-editor-2'] = true;
        foreach (['light', 'standard', 'value', 'flex'] as $key) {
            $responseData['key-rows10'][] = ['key' => $key ?? null, 'meta' => $meta ?? null];
        }
        for ($i = 0; $i < 6; $i++) {
            $itemViewIndex11 = ($itemViewIndex11 ?? -1) + 1;
            $meal = $meta['meals'][$i] ?? [];
            $responseData['item-rows11'][$itemViewIndex11]['form-grid-5'] = ['i' => $i ?? null, 'meal' => $meal
                ?? null];
            for ($j = 0; $j < 3; $j++) {
                $responseData['item-rows11'][$itemViewIndex11]['item-rows12'][] = ['j' => $j ?? null, 'meal' => $meal ?? null];
            }
            $responseData['item-rows11'][$itemViewIndex11]['checkline'] = ['i' => $i ?? null, 'meal' => $meal ??
                null];
        }
        $responseData['content-3'] = true;
        $responseData['checkline-2'] = [
            'edit' => $edit ?? null,
            'adminToolsService' => $this->adminToolsService,
        ];
        foreach ($offers as $o) {
            $responseData['o-rows13'][] = [
                'o' => $o ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['content-4'] = ['adminToolsService' => $this->adminToolsService];
        $panels[] = $this->views->make(
            'admin.page.offers.panel',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function show(string $tab, callable $content): Response
    {
        $this->adminToolsService->adminRequire($this->adminToolsService->adminTabPermission($tab));
        if ((($this->request->query('export') ?? null) !== null)) {
            if ($tab === 'accounting') {
                $this->adminAccountingControlsService->accountingExport();
            } else {
                $this->adminToolsService->adminExport();
            }
        }
        if ((($this->request->query('print') ?? null) !== null) && $tab === 'bookings') {
            $panels = $this->adminToolsService->adminBookingDetail(
                $this->siteContextService->queryId('bookings', 'detail')
            );
            $this->response->setContent($this->views->make('shared.response', ['parts' => $panels]));
            throw new HttpResponseException($this->response);
        }
        $message = $this->siteContextService->takeFlash();
        $parts = $content();

        return $this->portalLayoutService->page('الإدارة', $this->views->make(
            'admin.page.show.page-markup',
            [
                'adminToolsService' => $this->adminToolsService,
                'travelBookingService' => $this->travelBookingService,
                'tab' => $tab,
                'siteContextService' => $this->siteContextService,
                'message' => $message,
                'parts' => $parts,
            ],
        ));
    }
}
