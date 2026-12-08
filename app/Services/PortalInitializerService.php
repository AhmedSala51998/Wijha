<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Mcamara\LaravelLocalization\LaravelLocalization;

#[Scoped]
final class PortalInitializerService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly AirlineDemoFlightsService $airlineDemoFlightsService,
        private readonly DynamicDefaultsService $dynamicDefaultsService,
        private readonly GlobalAirlinesService $globalAirlinesService,
        private readonly HotelEnhancementsService $hotelEnhancementsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly LaravelLocalization $localization,
    ) {}

    public function initialize(bool $http = true): void
    {
        if ($http) {
            if ((($this->session->get('portal.last_activity') ?? null) !== null)
                && time() - (int) $this->session->get('portal.last_activity') > 1800) {
                $this->request->session()->invalidate();
            }
            $this->session->put('portal.last_activity', time());
        }
        $this->response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $this->response->headers->set('X-Content-Type-Options', 'nosniff');
        $this->response->headers->set('X-Frame-Options', 'DENY');
        $this->response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ((($this->request->query('lang') ?? null) !== null)
            && in_array($this->request->query('lang'), ['ar', 'en'], true)) {
            $this->session->put('portal.lang', $this->request->query('lang'));
        }
        $this->localization->setLocale($this->session->get('portal.lang') ?? 'ar');
        if (! $this->pricingBaggageService->pricingReady()) {
            $this->response->setStatusCode(503);
            throw new HttpResponseException($this->response->setContent(('استورد database/migrate_pricing_baggage.sql في قاعدة وجهة '
                    .'الحالية لتفعيل ')
                    .'إعدادات التسعير والأمتعة. لا تحذف قاعدة البيانات.'));
        }
        $this->dynamicDefaultsService->initializeDynamicContent();
        $this->globalAirlinesService->initializeGlobalAirlines();
        $this->globalAirlinesService->initializeCurrentAirlines();
        $this->globalAirlinesService->initializeExpandedFlights();
        $this->airlineDemoFlightsService->initializeAirlineDemoFlights();
        $this->hotelEnhancementsService->initializeHotelEnhancements();
        $this->bookingLifecycleService->initializeTravelServices();
        $this->bookingLifecycleService->expireBookingHolds();
        if (! empty($this->session->get('portal.user_id'))) {

            $preference = $this->connection->table('user_preferences')
                ->select('currency_code')
                ->where('user_id', $this->session->get('portal.user_id'))
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $this->session->put('portal.currency', (array_values($preference->first(null, []))[0] ?? false) ?:
                'SAR');
        }
    }
}
