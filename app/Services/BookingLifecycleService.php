<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Translation\Translator;

#[Scoped]
final class BookingLifecycleService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly SiteContextService $siteContextService,
        private readonly Translator $translator,
        private readonly Factory $views,
    ) {}

    public function bookingCancelledExtras(array $b): void
    {
        $this->connection->table('booking_seats')
            ->where('booking_id', $b['id'])
            ->delete();
        $this->queueNotice(
            $b,
            'cancelled-'.$b['id'],
            'إلغاء الحجز | Booking cancelled',
            'تم إلغاء الطلب. | Your booking was cancelled.'
        );

        $q = $this->connection->table('loyalty_ledger')
            ->selectRaw('COALESCE(SUM(points),0)')
            ->where('booking_id', $b['id'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $points = (int) (array_values($q->first(null, []))[0] ?? false);
        if ($points !== 0) {
            $this->connection->table('loyalty_ledger')
                ->insertOrIgnore([
                    'user_id' => $b['user_id'],
                    'booking_id' => $b['id'],
                    'event_key' => 'reversed-'.$b['id'],
                    'points' => -$points,
                    'details' => 'عكس نقاط الطلب الملغي',
                ]);
        }
    }

    public function bookingEvent(int $id, string $key, string $detail): void
    {
        $this->connection->table('booking_events')
            ->insert([
                'booking_id' => $id,
                'event_key' => $key,
                'details' => $detail,
            ]);
    }

    public function bookingPaidExtras(int $id): void
    {

        $q = $this->connection->table('bookings')
            ->where('id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $b = $q->first(null, false);
        if (! $b || ! in_array($b['status'], ['paid', 'paid_demo'], true)) {
            return;
        }
        $this->queueNotice(
            $b,
            'paid-'.$id,
            'تأكيد الحجز | Booking confirmation',
            'lang='.($this->siteContextService->currentLanguage() === 'en' ? 'en' : 'ar'),
        );
        $this->connection->table('loyalty_ledger')
            ->where('event_key', 'reversed-'.$id)
            ->delete();
        $points = (int) floor((float) $b['total'] * max(0, $this->serviceSetting('loyalty_rate')));
        $this->connection->table('loyalty_ledger')
            ->upsert([
                'user_id' => $b['user_id'],
                'booking_id' => $id,
                'event_key' => 'earned-'.$id,
                'points' => $points,
                'details' => 'نقاط الحجز المكتمل',
            ], ['event_key'], [
                'points',
            ]);
    }

    /** Confirm a booking paid by the company while keeping the customer's balance open. */
    public function bookingCompanyCreditExtras(int $id): void
    {
        $b = (array) ($this->connection->table('bookings')->where('id', $id)->first() ?? []);
        if (($b['status'] ?? '') !== 'company_credit') {
            return;
        }
        $this->queueNotice(
            $b,
            'paid-'.$id,
            'تأكيد الحجز | Booking confirmation',
            'lang='.($this->siteContextService->currentLanguage() === 'en' ? 'en' : 'ar'),
        );
    }

    public function bookingIsConfirmed(array $booking): bool
    {
        return in_array((string) ($booking['status'] ?? ''), ['paid', 'paid_demo', 'company_credit'], true);
    }

    public function bookingServiceEligible(array $b): bool
    {
        if (! $this->bookingIsConfirmed($b) || $b['travel_date'] < date('Y-m-d')) {
            return false;
        }
        if (($b['kind'] ?? '') === 'flight') {
            $snap = json_decode($b['flight_details'] ?? '', true) ?: [];
            $departure = $snap['legs'][0]['departure'] ?? null;
            if ($departure && strtotime($departure) <= time()) {
                return false;
            }
        }

        return true;
    }

    public function bookingServiceLabel(string $key): string
    {
        $labels = [
            'change' => ['تغيير الحجز', 'Booking change'],
            'cancel' => ['إلغاء الحجز', 'Cancellation'],
            'quoted' => ['بانتظار موافقتك', 'Awaiting your acceptance'],
            'accepted' => ['بانتظار تنفيذ الإدارة', 'Awaiting admin execution'],
            'completed_demo' => ['تم التنفيذ تجريبيًا', 'Demo completed'],
            'rejected' => ['مرفوض', 'Rejected'],
            'withdrawn' => ['تم سحب الطلب', 'Withdrawn'],
            'requested' => ['قيد المراجعة', 'Under review'],
        ];

        return isset($labels[$key]) ? $this->serviceText(...$labels[$key]) : $key;
    }

    public function expireBookingHolds(): void
    {
        // Old pending bookings get a new grace period on upgrade; never cancel legacy records immediately.
        $minutes = max(5, min(120, (int) $this->serviceSetting('hold_minutes')));
        $this->connection->table('bookings')
            ->where('status', 'pending_payment')
            ->whereNull('hold_expires_at')
            ->update(['hold_expires_at' => $this->connection->raw("DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE)")]);
        $ids = $this->connection->table('bookings')
            ->select('id')
            ->where('status', 'pending_payment')
            ->whereRaw('hold_expires_at<=NOW()')
            ->orderByRaw('id')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row)->map(static fn (array $row) => array_values($row)[0])->all();
        foreach ($ids as $id) {
            $connection = $this->connection;
            $connection->beginTransaction();
            try {

                $q = $connection->table('bookings')
                    ->selectRaw('*,hold_expires_at<=NOW() AS hold_expired')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $b = $q->first(null, false);
                if ($b && $b['status'] === 'pending_payment'
                    && (int) $b['hold_expired'] === 1) {
                    $connection->table('bookings')
                        ->where('id', $id)
                        ->update([
                            'status' => 'cancelled',
                            'cancel_reason' => 'hold_expired',
                        ]);
                    $connection->table('booking_seats')
                        ->where('booking_id', $id)
                        ->delete();
                    $this->bookingCancelledExtras($b);
                    $this->bookingEvent((int) $id, 'hold_expired', 'انتهت مهلة الحجز وأُتيح المخزون مجددًا');
                    $this->queueNotice(
                        $b,
                        'expired-'.$id,
                        'انتهت مهلة الحجز | Hold expired',
                        'انتهت مهلة الطلب غير المدفوع. | The unpaid booking hold has expired.'
                    );
                }
                $connection->commit();
            } catch (\Throwable $e) {
                if ($e instanceof HttpResponseException) {
                    throw $e;
                }
                if ($connection->transactionLevel()) {
                    $connection->rollBack();
                }
                throw $e;
            }
        }
    }

    public function initializeTravelServices(): void
    {
        $connection = $this->connection;

        $q = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'travel_services_v1')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false) !== false) {
            return;
        }
        foreach (explode(';', file_get_contents(base_path('database/migrate_services.sql'))) as $sql) {
            if (trim($sql) !== '') {
                $connection->unprepared($sql);
            }
        }
        $columns = $connection->getSchemaBuilder()->getColumnListing('bookings');
        foreach ([
            'hold_expires_at' => 'DATETIME DEFAULT NULL',
            'cancel_reason' => 'VARCHAR(80) DEFAULT NULL',
            'original_total' => 'DECIMAL(12,2) DEFAULT NULL',
        ] as $name => $type) {
            if (! in_array($name, $columns, true)) {
                $connection->unprepared("ALTER TABLE bookings ADD {$name} {$type}");
            }
        }
        $connection->table('site_content')
            ->insertOrIgnore([
                'content_key' => 'travel_services_v1',
                'content_value' => '1',
            ]);
    }

    public function queueNotice(
        array $b,
        string $key,
        string $subject,
        string $body,
    ): void {
        $this->connection->table('notification_outbox')
            ->insertOrIgnore([
                'user_id' => $b['user_id'],
                'booking_id' => $b['id'],
                'event_key' => $key,
                'email' => $b['contact_email'],
                'subject' => $subject,
                'body' => $body.' — '.$b['reference_code'],
            ]);
    }

    public function registerBookingHold(int $id): void
    {
        $minutes = max(5, min(120, (int) $this->serviceSetting('hold_minutes')));
        $this->connection->table('bookings')
            ->where('id', $id)
            ->where('status', 'pending_payment')
            ->whereNull('hold_expires_at')
            ->update(['hold_expires_at' => $this->connection->raw("DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE)")]);

        $q = $this->connection->table('bookings')
            ->where('id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $b = $q->first(null, false);
        if ($b) {
            $this->queueNotice(
                $b,
                'created-'.$id,
                'طلب حجز جديد | New booking',
                ('تم تسجيل طلبك. أكمل الدفع التجريبي قبل انتهاء المهلة. | '
                    .'Complete demo ')
                    .'payment before the hold expires.'
            );
        }
    }

    public function adminActionForm(int $id = 0): string
    {
        return $this->views->make(
            'admin.booking-services.admin-action-form',
            [
                'siteContextService' => $this->siteContextService,
                'id' => $id,
            ]
        )->render();
    }

    public function formToken(int $id = 0): string
    {
        return $this->views->make(
            'site.booking-lifecycle.service-form.token',
            [
                'siteContextService' => $this->siteContextService,
                'id' => $id,
            ]
        )->render();
    }

    public function serviceSetting(string $key): float
    {

        $q = $this->connection->table('service_settings')
            ->select('setting_value')
            ->where('setting_key', $key)
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return (float) (array_values($q->first(null, []))[0] ?? false);
    }

    public function text(string $key): string
    {
        return $this->translator->get($key);
    }

    public function serviceText(string $ar, string $en): string
    {
        return $this->translator->getLocale() === 'en' ? $en : $ar;
    }
}
