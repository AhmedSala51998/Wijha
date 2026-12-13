<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class BookingPaymentService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly PaymentMethodCatalogService $paymentMethods,
        private readonly InstallmentPaymentService $installmentPayments,
        private readonly TravelDiscountsService $travelDiscountsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showPay(): Response
    {
        $this->response->setStatusCode(410);
        return $this->portalLayoutService->page(
            'تم إيقاف الدفع التجريبي',
            $this->views->make('site.booking-payment.show-pay.shell')
        );
    }

    public function showPayment(): Response
    {
        $reference = (string) ($this->request->query('ref') ?? '');
        $b = $reference !== ''
            ? $this->travelBookingService->ownedBookingByReference($reference)
            : $this->travelBookingService->ownedBooking(
                $this->siteContextService->queryId('bookings', 'id')
            );
        if (! $b) {
            $this->response->setStatusCode(404);

            return $this->portalLayoutService->page(
                'غير موجود',
                $this->views->make('site.booking-payment.show-payment.shell', [
                    'language' => $this->siteContextService->currentLanguage(),
                ])
            );
        }
        if (($b['kind'] ?? '') === 'flight'
            && ($b['status'] ?? '') === 'pending_payment'
            && $this->flightSnapshotUnavailable($b)) {
            $this->cancelUnavailableFlightBooking($b);
        }
        $paymentHoldSeconds = null;
        if (($b['status'] ?? '') === 'pending_payment') {
            if (empty($b['hold_expires_at'])) {
                $this->bookingLifecycleService->registerBookingHold((int) $b['id']);
            }
            $paymentHoldSeconds = max(0, (int) $this->connection->table('bookings')
                ->where('id', (int) $b['id'])
                ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, NOW(), hold_expires_at), 0), 0) AS seconds_left')
                ->value('seconds_left'));

            if ($paymentHoldSeconds <= 0) {
                $this->bookingLifecycleService->expireBookingHolds();
                $this->siteContextService->flash(
                    $this->siteContextService->currentLanguage() === 'en'
                        ? 'The payment time expired. Choose your offer again.'
                        : 'انتهت مهلة الدفع. اختر العرض من جديد.',
                    'error'
                );
                $this->travelBookingService->redirect(($b['kind'] ?? '') === 'flight'
                    ? $this->flightSearchUrl($b)
                    : $this->siteContextService->url('/search', ['kind' => 'hotel']));
            }
        }
        $moyasarEnabled = (bool) config('moyasar.enabled');
        $moyasarKeysPresent = (string) config('moyasar.publishable_key') !== ''
            && (string) config('moyasar.secret_key') !== '';
        $cardMethodEnabled = (bool) $this->paymentMethods->findEnabled('visa');
        $moyasarConfigured = $moyasarEnabled && $moyasarKeysPresent && $cardMethodEnabled;
        $moyasarSetupReason = ! $moyasarEnabled ? 'disabled'
            : (! $moyasarKeysPresent ? 'keys' : (! $cardMethodEnabled ? 'method' : ''));

        $form = $this->views->make('site.booking-payment.show-payment.form', [
            'booking' => $b,
            'year' => (int) date('Y'),
            'travelBookingService' => $this->travelBookingService,
            'siteContextService' => $this->siteContextService,
            'paymentMethods' => $this->paymentMethods,
            'travelDiscountsService' => $this->travelDiscountsService,
            'language' => $this->siteContextService->currentLanguage(),
            'moyasarConfigured' => $moyasarConfigured,
            'moyasarSetupReason' => $moyasarSetupReason,
            'tabbyConfigured' => $this->installmentPayments->available('tabby'),
            'tamaraConfigured' => $this->installmentPayments->available('tamara'),
            'paymentHoldSeconds' => $paymentHoldSeconds,
            'paymentHoldExpiredUrl' => ($b['kind'] ?? '') === 'flight'
                ? $this->flightSearchUrl($b)
                : $this->siteContextService->url('/search', ['kind' => 'hotel']),
        ]);

        return $this->portalLayoutService->page('الدفع', $form);
    }

    private function flightSnapshotUnavailable(array $booking, bool $lockOffers = false): bool
    {
        $snapshot = json_decode((string) ($booking['flight_details'] ?? ''), true) ?: [];
        $legs = $snapshot['legs'] ?? [];
        if (! is_array($legs) || $legs === []) {
            $legs = [[
                'offer_id' => $booking['offer_id'] ?? 0,
                'date' => $booking['travel_date'] ?? '',
            ]];
        }
        $offers = [];
        foreach ($legs as $leg) {
            $offerId = (int) ($leg['offer_id'] ?? 0);
            $date = (string) ($leg['date'] ?? '');
            if ($offerId < 1 || ! $this->siteContextService->validDate($date)) {
                return true;
            }
            if (! array_key_exists($offerId, $offers)) {
                $query = $this->connection->table('offers')
                    ->where('id', $offerId)
                    ->where('kind', 'flight')
                    ->where('active', 1);
                if ($lockOffers) {
                    $query->lockForUpdate();
                }
                $row = $query->first();
                $offers[$offerId] = $row ? (array) $row : null;
            }
            $offer = $offers[$offerId];
            if (! $offer || ! $this->flightScheduleService->isAvailable($offer, $date)) {
                return true;
            }
        }

        return false;
    }

    private function cancelUnavailableFlightBooking(array $booking): never
    {
        $connection = $this->connection;
        $connection->beginTransaction();
        $locked = $connection->table('bookings')
            ->where('id', $booking['id'])
            ->where('user_id', $this->session->get('portal.user_id'))
            ->where('status', 'pending_payment')
            ->lockForUpdate()
            ->first();
        if ($locked) {
            $connection->table('bookings')->where('id', $booking['id'])->update([
                'status' => 'cancelled',
                'cancel_reason' => 'flight_unavailable',
            ]);
            $connection->table('booking_seats')->where('booking_id', $booking['id'])->delete();
        }
        $connection->commit();
        if ($locked) {
            $this->bookingLifecycleService->bookingEvent(
                (int) $booking['id'],
                'flight_unavailable',
                'تم إلغاء الحجز تلقائيًا لأن موعد الرحلة انتهى قبل الدفع.',
            );
        }
        $this->siteContextService->flash($this->unavailableFlightMessage(), 'error');
        $this->travelBookingService->redirect($this->flightSearchUrl($booking));
    }

    private function unavailableFlightMessage(): string
    {
        return $this->siteContextService->currentLanguage() === 'en'
            ? 'This flight is no longer available. Choose another flight.'
            : 'الرحلة لم تعد متاحة. اختر رحلة أخرى.';
    }

    private function flightSearchUrl(array $booking): string
    {
        $snapshot = json_decode((string) ($booking['flight_details'] ?? ''), true) ?: [];
        $legs = $snapshot['legs'] ?? [];
        $first = $legs[0] ?? [];
        $query = [
            'kind' => 'flight',
            'from' => (string) ($first['from'] ?? $booking['city_from'] ?? ''),
            'to' => (string) ($first['to'] ?? $booking['city_to'] ?? ''),
            'date' => (string) ($first['date'] ?? $booking['travel_date'] ?? date('Y-m-d')),
            'guests' => max(1, (int) ($booking['guests'] ?? 1)),
        ];
        if (count($legs) === 2) {
            $query['trip'] = 'return';
            $query['return_date'] = (string) ($legs[1]['date'] ?? '');
        } elseif (count($legs) > 2) {
            $query['trip'] = 'multi';
            $query['leg_from'] = array_column($legs, 'from');
            $query['leg_to'] = array_column($legs, 'to');
            $query['leg_date'] = array_column($legs, 'date');
        }

        return $this->siteContextService->url('/search', $query);
    }
}
