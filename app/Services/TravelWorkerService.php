<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

#[Scoped]
final class TravelWorkerService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly HotelsService $hotelsService,
        private readonly MailerService $mailerService,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly MoyasarPaymentService $moyasarPaymentService,
        private readonly Factory $views,
    ) {}

    public function process(): void
    {
        $this->bookingLifecycleService->expireBookingHolds();
        $this->moyasarPaymentService->processPendingRefunds();
        $this->connection->table('price_alerts')
            ->where('active', 1)
            ->where('travel_date', '<', date('Y-m-d'))
            ->update(['active' => 0]);
        foreach ($this->connection->table('bookings')
            ->whereIn('status', ['paid', 'paid_demo', 'company_credit'])
            ->whereRaw('travel_date=DATE_ADD(CURDATE(),INTERVAL 1 DAY)')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $b) {
            $this->bookingLifecycleService->queueNotice(
                $b,
                'reminder-'.$b['id'],
                'تذكير السفر/الإقامة | Travel reminder',
                ('موعد رحلتك أو إقامتك غدًا. راجع تفاصيل الحجز. | Your trip or '
                    .'stay starts ')
                    .'tomorrow. Please check your booking details.'
            );
        }
        $q = $this->connection->table('price_alerts as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->selectRaw('a.*,u.email')
            ->whereRaw(('a.active=1 AND a.travel_date>=CURDATE() AND (a.last_notified '
                            .'IS NULL OR ')
            .'a.last_notified<CURDATE())')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        foreach ($q->all() as $alert) {
            $o = $this->travelBookingService->offer((int) $alert['offer_id']);
            if (! $o) {
                $this->connection->table('price_alerts')
                    ->where('id', (int) $alert['id'])
                    ->update(['active' => 0]);
                continue;
            }
            if ($o['kind'] === 'flight') {
                if (! $this->flightScheduleService->isAvailable($o, (string) $alert['travel_date'])) {
                    $this->connection->table('price_alerts')
                        ->where('id', (int) $alert['id'])
                        ->update(['active' => 0]);
                    continue;
                }
                $price = $this->flightPlansService->flightLowestPrice($o, $alert['travel_date']);
                if (($this->travelBookingService->remainingSeats($o, $alert['travel_date']) ?? 0) < 1) {
                    continue;
                }
            } else {
                $stayContext = json_decode((string) ($alert['stay_data'] ?? ''), true) ?: [];
                $stayContext['date'] = $alert['travel_date'];
                $stayContext['end'] = (string) ($stayContext['end']
                    ?? (new \DateTimeImmutable($alert['travel_date']))->modify('+1 day')->format('Y-m-d'));
                try {
                    $stay = $this->hotelsService->hotelStay($stayContext);
                } catch (\DomainException) {
                    $this->connection->table('price_alerts')
                        ->where('id', (int) $alert['id'])
                        ->update(['active' => 0]);
                    continue;
                }
                $prices = [];

                $rq = $this->connection->table('hotel_rooms')
                    ->select('id')
                    ->where('offer_id', $o['id'])
                    ->where('active', 1)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                foreach ($rq->map(static fn (array $row) => array_values($row)[0])->all() as $rid) {
                    $room = $this->hotelsService->hotelRoom((int) $rid);
                    if (! $room) {
                        continue;
                    }
                    try {
                        $quote = $this->hotelsService->hotelQuote($room, $stay);
                        if ($quote['available']) {
                            $prices[] = $quote['total'];
                        }
                    } catch (\DomainException) {
                        continue;
                    }
                }
                if (! $prices) {
                    continue;
                }
                $price = min($prices);
            }
            if ($price > (float) $alert['target_price']) {
                continue;
            }
            $this->connection->table('notification_outbox')
                ->insertOrIgnore([
                    'user_id' => $alert['user_id'],
                    'event_key' => 'alert-'.$alert['id'].'-'.date('Y-m-d'),
                    'email' => $alert['email'],
                    'subject' => 'تنبيه السعر | Price alert',
                    'body' => $o['title'].' — SAR '.number_format($price, 2),
                ]);
            $this->connection->table('price_alerts')
                ->where('id', $alert['id'])
                ->update([
                    'last_notified' => $this->connection->raw('CURDATE()'),
                ]);
        }
        $lock = (array_values($this->connection->query()
            ->selectRaw('GET_LOCK(\'wijha-notification-worker\',0)')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->first(null, []))[0] ?? false);
        if ((int) $lock !== 1) {
            throw new HttpResponseException($this->response);
        }
        try {
            foreach ($this->connection->table('notification_outbox')
                ->where('status', 'queued')
                ->where('attempts', '<', 5)
                ->orderByRaw('id')
                ->limit(20)
                ->get()
                ->map(static fn (object $row): array => (array) $row)->all() as $notice) {
                $claimed = $this->connection->table('notification_outbox')
                    ->where('id', $notice['id'])
                    ->where('status', 'queued')
                    ->where('attempts', '<', 5)
                    ->update([
                        'status' => 'sending',
                        'attempts' => $this->connection->raw('attempts+1'),
                    ]);
                if ($claimed !== 1) {
                    continue;
                }
                try {
                    $paidEvent = ! empty($notice['booking_id'])
                        && $notice['event_key'] === 'paid-'.$notice['booking_id'];
                    $mailLanguage = str_contains((string) ($notice['body'] ?? ''), 'lang=en') ? 'en' : 'ar';
                    $attachments = [];
                    $inlineImages = [];
                    if ($paidEvent) {
                        // Do not mark a confirmation sent if its PDFs could not be generated.
                        // The normal failure handler keeps the notice queued for a later retry.
                        $attachments = $this->customerTaxInvoiceService->emailAttachments(
                            (int) $notice['booking_id'],
                            $mailLanguage,
                        );
                        $html = $this->customerTaxInvoiceService->emailHtml(
                            (int) $notice['booking_id'],
                            $mailLanguage,
                            true,
                        );
                        try {
                            $inlineImages = $this->customerTaxInvoiceService->emailInlineImages(
                                (int) $notice['booking_id'],
                            );
                        } catch (\Throwable $imageError) {
                            // Keep the confirmation and PDFs deliverable when optional QR PNG rendering is unavailable.
                            logger()->warning('Booking confirmation QR preview could not be generated.', [
                                'booking_id' => $notice['booking_id'],
                                'message' => $imageError->getMessage(),
                            ]);
                        }
                    } else {
                        $html = $this->views->make('shared.travel-worker.process.html', ['notice' => $notice ?? null])
                            ->render();
                    }
                    $this->mailerService->sendTravelEmail(
                        $notice['email'],
                        $notice['subject'],
                        $html,
                        $attachments,
                        $inlineImages,
                    );
                    $this->connection->table('notification_outbox')
                        ->where('id', $notice['id'])
                        ->update([
                            'status' => 'sent',
                            'last_error' => null,
                            'sent_at' => $this->connection->raw('NOW()'),
                        ]);
                } catch (\Throwable $e) {
                    if ($e instanceof HttpResponseException) {
                        throw $e;
                    }
                    $this->connection->table('notification_outbox')
                        ->where('id', $notice['id'])
                        ->update([
                            'status' => 'queued',
                            'last_error' => mb_substr($e->getMessage(), 0, 300),
                        ]);
                    logger()->error('Travel notification delivery failed.', [
                        'notification_id' => $notice['id'],
                        'booking_id' => $notice['booking_id'] ?? null,
                        'event_key' => $notice['event_key'] ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            }
            $this->connection->table('site_content')
                ->upsert([
                    'content_key' => 'travel_worker_last_run',
                    'content_value' => date('Y-m-d H:i:s'),
                ], ['content_key'], [
                    'content_value',
                ]);
        } finally {
            $this->connection->query()
                ->selectRaw('RELEASE_LOCK(\'wijha-notification-worker\')')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
        }
    }
}
