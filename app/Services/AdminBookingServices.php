<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class AdminBookingServices
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly BookingServicesHtmlService $bookingServicesHtmlService,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly OperationalHealthService $operationalHealthService,
        private readonly SiteContextService $siteContextService,
        private readonly SupportService $supportService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function supportReply(): void
    {
        $this->supportService->adminSupportSave();
        $this->completeAction((int) ($this->request->post('id') ?? 0), 'support_reply');
    }

    public function decideBookingService(): void
    {
        $id = (int) ($this->request->post('id') ?? 0);
        $this->adminToolsService->adminRequire('bookings');
        $this->bookingServicesHtmlService->decideBookingService(
            $id,
            ($this->request->post('decision') ?? '') === 'approve',
            mb_substr(trim((string) ($this->request->post('note') ?? '')), 0, 1000)
        );
        $this->completeAction($id, 'decision');
    }

    public function savePricingSettings(): void
    {
        $this->adminToolsService->adminRequire('pricing');
        $values = [];
        foreach ([
            'hold_minutes' => [5, 120],
            'cancel_fee_percent' => [0, 100],
            'change_fee' => [0, 100000],
            'loyalty_rate' => [0, 100],
            'points_per_sar' => [1, 100000],
            'fare_light_refund_percent' => [0, 100],
            'fare_standard_refund_percent' => [0, 100],
            'fare_value_refund_percent' => [0, 100],
            'fare_flex_refund_percent' => [0, 100],
        ] as $key => $limits) {
            $value = filter_var($this->request->post($key) ?? '', FILTER_VALIDATE_FLOAT);
            if ($value === false || $value < $limits[0] || $value > $limits[1]) {
                throw new \DomainException('راجع إعدادات الخدمة.');
            }
            $values[$key] = (string) $value;
        }
        $this->connection->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $this->connection->table('service_settings')
                    ->where('setting_key', $key)
                    ->update(['setting_value' => $value]);
            }
            $this->connection->commit();
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $this->connection->rollBack();
            throw $e;
        }
        $this->completeAction(0, 'settings');
    }

    public function saveCurrency(): void
    {
        $this->adminToolsService->adminRequire('pricing');
        $code = strtoupper(trim((string) ($this->request->post('code') ?? '')));
        $rate = filter_var($this->request->post('rate') ?? '', FILTER_VALIDATE_FLOAT);
        if (! preg_match('/^[A-Z]{3}$/', $code) || $rate === false || $rate <= 0
            || $rate > 1000000 || $code === 'SAR' && (float) $rate !== 1.0) {
            throw new \DomainException('راجع العملة ومعدل التحويل مقابل الريال.');
        }
        $this->connection->table('currency_rates')->upsert([
            'code' => $code,
            'rate' => $rate,
            'label' => $code,
            'label_en' => $code,
            'active' => $code === 'SAR' || (($this->request->post('active') ?? null) !== null) ? 1 : 0,
        ], ['code'], ['rate', 'label', 'label_en', 'active', 'updated_at' => $this->connection->raw('NOW()')]);
        $this->completeAction(0, 'currency');
    }

    public function savePromo(): void
    {
        $this->adminToolsService->adminRequire('pricing');
        $code = strtoupper(trim((string) ($this->request->post('code') ?? '')));
        $type = (string) ($this->request->post('discount_type') ?? '');
        $value = filter_var($this->request->post('discount_value') ?? '', FILTER_VALIDATE_FLOAT);
        $start = (string) ($this->request->post('starts_at') ?? '');
        $end = (string) ($this->request->post('ends_at') ?? '');
        if (! preg_match('/^[A-Z0-9]{3,30}$/', $code)
            || ! in_array($type, ['percent', 'fixed'], true)
            || $value === false || $value <= 0 || $value > ($type === 'percent' ? 100 : 1000000)
            || ! $this->siteContextService->validDate($start)
            || ! $this->siteContextService->validDate($end) || $end < $start) {
            throw new \DomainException('راجع الكوبون والتواريخ.');
        }
        $max = max(0, min(1000000, (float) ($this->request->post('max_discount') ?? 0)));
        $min = max(0, min(1000000, (float) ($this->request->post('min_total') ?? 0)));
        $limit = max(0, min(1000000, (int) ($this->request->post('usage_limit') ?? 0)));
        $per = max(1, min(1000, (int) ($this->request->post('per_user_limit') ?? 1)));
        $this->connection->table('promo_codes')->upsert([
            'code' => $code,
            'discount_type' => $type,
            'discount_value' => $value,
            'max_discount' => $max,
            'min_total' => $min,
            'usage_limit' => $limit,
            'per_user_limit' => $per,
            'starts_at' => $start,
            'ends_at' => $end,
            'active' => (($this->request->post('active') ?? null) !== null) ? 1 : 0,
        ], ['code'], [
            'discount_type', 'discount_value', 'max_discount', 'min_total', 'usage_limit',
            'per_user_limit', 'starts_at', 'ends_at', 'active',
        ]);
        $this->completeAction(0, 'promo');
    }

    public function moderateReview(): void
    {
        $this->adminToolsService->adminRequire('content');
        $status = (string) ($this->request->post('status') ?? '');
        if (! in_array($status, ['published', 'rejected'], true)) {
            throw new \DomainException('حالة غير صحيحة.');
        }
        $id = (int) ($this->request->post('id') ?? 0);
        $this->connection->table('hotel_reviews')->where('id', $id)->update(['status' => $status]);
        $this->completeAction($id, 'review');
    }

    public function retryNotification(): void
    {
        $this->adminToolsService->adminRequire('bookings');
        $id = (int) ($this->request->post('id') ?? 0);
        $this->connection->table('notification_outbox')
            ->where('id', $id)
            ->where('status', '<>', 'sent')
            ->update(['status' => 'queued', 'attempts' => 0, 'last_error' => null]);
        $this->completeAction($id, 'retry');
    }

    private function completeAction(int $id, string $auditAction): never
    {
        $this->adminToolsService->adminAudit('services', (string) $id, $auditAction);
        $this->siteContextService->flash('تم حفظ التغييرات.');
        $this->travelBookingService->redirect('/admin/services');
    }

    public function adminServicesRender(): array
    {
        $english = $this->request->query('lang', $this->siteContextService->currentLanguage()) === 'en';
        $panels = [];
        $panels[] = $this->views->make('admin.booking-services.admin-services-render.service-grid');
        if ($this->adminToolsService->adminCan('bookings')) {
            array_push($panels, ...$this->operationalHealthService->adminOperationalHealth());
        }
        if ($this->adminToolsService->adminCan('pricing')) {
            $responseData = [];
            $responseData['box'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
            $pricingLabels = $english ? [
                'hold_minutes' => 'Booking hold time (minutes)',
                'cancel_fee_percent' => 'Cancellation fee (%)',
                'change_fee' => 'Change fee (SAR)',
                'loyalty_rate' => 'Loyalty points earned per SAR',
                'points_per_sar' => 'Points required for SAR 1 discount',
                'fare_light_refund_percent' => 'Light fare refund rate (%)',
                'fare_standard_refund_percent' => 'Value fare refund rate (%)',
                'fare_value_refund_percent' => 'Value Plus fare refund rate (%)',
                'fare_flex_refund_percent' => 'Flex fare refund rate (%)',
            ] : [
                'hold_minutes' => 'مهلة الحجز بالدقائق',
                'cancel_fee_percent' => 'رسوم الإلغاء %',
                'change_fee' => 'رسوم التغيير بالريال',
                'loyalty_rate' => 'النقاط المكتسبة لكل ريال',
                'points_per_sar' => 'عدد النقاط لخصم ريال واحد',
                'fare_light_refund_percent' => 'نسبة استرداد Light %',
                'fare_standard_refund_percent' => 'نسبة استرداد Value %',
                'fare_value_refund_percent' => 'نسبة استرداد Value Plus %',
                'fare_flex_refund_percent' => 'نسبة استرداد Flex %',
            ];
            foreach ($pricingLabels as $key => $label) {
                $responseData['label-rows1'][] = [
                    'label' => $label ?? null,
                    'key' => $key ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                ];
            }
            $responseData['btn'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
            $couponLabels = $english ? [
                'discount_value' => 'Discount amount',
                'max_discount' => 'Maximum discount (0 = no limit)',
                'min_total' => 'Minimum booking total',
                'usage_limit' => 'Total usage limit (0 = no limit)',
                'per_user_limit' => 'Usage limit per customer',
            ] : [
                'discount_value' => 'قيمة الخصم',
                'max_discount' => 'الحد الأعلى للخصم (0 بدون حد)',
                'min_total' => 'الحد الأدنى للحجز',
                'usage_limit' => 'حد الاستخدام الإجمالي (0 بدون حد)',
                'per_user_limit' => 'حد الاستخدام للعميل',
            ];
            foreach ($couponLabels as $key => $label) {
                $responseData['label-rows2'][] = ['label' => $label ?? null, 'key' => $key ?? null];
            }
            $responseData['btn-2'] = true;
            $panels[] = $this->views->make(
                'admin.booking-services.admin-services-render.panel-2',
                ['sections' => $responseData ?? []],
            );
            foreach ($this->connection->table('promo_codes')
                ->select('code', 'discount_type', 'discount_value', 'ends_at', 'active')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $r) {
                $panels[] = $this->views->make(
                    'admin.booking-services.admin-services-render.box-2',
                    ['r' => $r ?? null]
                );
            }
            foreach ($this->connection->table('currency_rates')
                ->select('code', 'rate', 'active', 'updated_at')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $r) {
                $panels[] = $this->views->make(
                    'admin.booking-services.admin-services-render.box-2',
                    ['r' => $r ?? null]
                );
            }
        }
        $panels[] = $this->views->make('admin.booking-services.admin-services-render.content');
        if ($this->adminToolsService->adminCan('bookings')) {
            $panels[] = $this->views->make('admin.booking-services.admin-services-render.h2');
            foreach ($this->connection->table('booking_services as r')
                ->join('bookings as b', 'b.id', '=', 'r.booking_id')
                ->selectRaw('r.*,b.reference_code')
                ->orderByRaw('r.id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $r) {
                $payload = json_decode($r['payload'], true);
                $panels[] = $this->views->make(
                    'admin.booking-services.admin-services-render.box-3',
                    [
                        'r' => $r ?? null,
                        'payload' => $payload ?? null,
                        'travelBookingService' => $this->travelBookingService,
                        'bookingLifecycleService' => $this->bookingLifecycleService,
                        'flightPlansService' => $this->flightPlansService,
                    ]
                );
            }
            array_push($panels, ...$this->supportService->adminSupportRender());
            $notifications = $this->connection->table('notification_outbox as n')
                ->leftJoin('bookings as b', 'b.id', '=', 'n.booking_id')
                ->select('n.id', 'n.event_key', 'n.email', 'n.subject', 'n.status', 'n.attempts',
                    'n.last_error', 'n.created_at', 'n.sent_at', 'b.reference_code')
                ->orderByRaw('n.id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row)->all();
            $responseData = [];
            $responseData['admin-notifications-workspace'] = ['adminToolsService' => $this->adminToolsService];
            if (! $notifications) {
                $responseData['admin-notifications-empty'] = true;
            } else {
                $responseData['admin-notifications-grid'] = true;
                foreach ($notifications as $r) {
                    $eventPrefix = explode('-', (string) $r['event_key'], 2)[0];
                    $eventLabel = match ($eventPrefix) {
                        'created' => $english ? 'New booking request' : 'طلب حجز جديد',
                        'paid' => $english ? 'Booking confirmed' : 'تأكيد الحجز',
                        'expired' => $english ? 'Booking hold expired' : 'انتهاء مهلة الحجز',
                        'cancelled' => $english ? 'Booking cancelled' : 'إلغاء الحجز',
                        'changed' => $english ? 'Booking changed' : 'تغيير الحجز',
                        'alert' => $english ? 'Price alert' : 'تنبيه سعر',
                        'reversed' => $english ? 'Booking reversal notice' : 'إشعار عكس الحجز',
                        default => $english ? 'Automated notification' : 'إشعار آلي',
                    };
                    $status = (string) $r['status'];
                    $statusLabel = $status === 'sent'
                        ? ($english ? 'Sent' : 'تم الإرسال')
                        : ($status === 'queued'
                            ? ((int) $r['attempts'] >= 5
                                ? ($english ? 'Needs attention' : 'تحتاج تدخلاً')
                                : ($english ? 'Queued' : 'في قائمة الانتظار'))
                            : ($english ? 'Status: '.$status : 'حالة: '.$status));
                    $statusClass = $status === 'sent' ? 'sent' : ($status === 'queued' ? (int) $r['attempts'] >=
                        5 ? 'attention' : 'queued' : 'other');
                    $responseData['r-rows1'][] = [
                        'adminToolsService' => $this->adminToolsService,
                        'eventLabel' => $eventLabel ?? null,
                        'statusClass' => $statusClass ?? null,
                        'statusLabel' => $statusLabel ?? null,
                        'r' => $r ?? null,
                        'status' => $status ?? null,
                        'bookingLifecycleService' => $this->bookingLifecycleService,
                        'siteContextService' => $this->siteContextService,
                    ];
                }
                $responseData['content'] = true;
            }
            $responseData['content-2'] = true;
            $panels[] = $this->views->make(
                'admin.booking-services.admin-services-render.panel-8',
                ['sections' => $responseData ?? []],
            );
        }
        if ($this->adminToolsService->adminCan('content')) {
            $panels[] = $this->views->make('admin.booking-services.admin-services-render.h2-2');
            foreach ($this->connection->table('hotel_reviews')
                ->orderByRaw('id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $r) {
                $panels[] = $this->views->make(
                    'admin.booking-services.admin-services-render.box-4',
                    [
                        'r' => $r ?? null,
                        'bookingLifecycleService' => $this->bookingLifecycleService,
                    ]
                );
            }
        }

        return $panels;
    }
}
