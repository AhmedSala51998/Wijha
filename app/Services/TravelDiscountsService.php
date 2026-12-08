<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class TravelDiscountsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function applyBookingDiscount(int $id, array $input): string
    {
        $u = $this->travelBookingService->requireUser();
        $connection = $this->connection;
        $connection->beginTransaction();
        try {

            $q = $connection->table('users')
                ->select('id')
                ->where('id', $u['id'])
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            $q = $connection->table('bookings')
                ->where('id', $id)
                ->where('user_id', $u['id'])
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $b = $q->first(null, false);
            if (! $b || $b['status'] !== 'pending_payment') {
                throw new \DomainException('الخصم متاح للطلب غير المدفوع فقط.');
            }

            $q = $connection->table('bookings')
                ->selectRaw('hold_expires_at>NOW()')
                ->where('id', $id)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (int) (array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('انتهت مهلة الطلب.');
            }
            $base = (float) ($b['original_total'] ?? $b['total']);
            $previousTotal = (float) $b['total'];
            $code = strtoupper(trim((string) ($input['code'] ?? '')));
            $points = filter_var($input['points'] ?? 0, FILTER_VALIDATE_INT);
            if ($points === false || $points < 0) {
                throw new \DomainException('عدد النقاط غير صحيح.');
            }
            if ($code === '' && $points === 0 && $previousTotal >= $base - 0.005) {
                $connection->commit();
                return 'none';
            }
            $discount = 0;
            if ($code !== '') {

                $q = $connection->table('promo_codes')
                    ->where('code', $code)
                    ->where('active', 1)
                    ->whereRaw('starts_at<=CURDATE()')
                    ->whereRaw('ends_at>=CURDATE()')
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $promo = $q->first(null, false);
                if (! $promo || $base < (float) $promo['min_total']) {
                    throw new \DomainException('الكوبون غير متاح لهذا الحجز.');
                }

                $q = $connection->table('promo_redemptions')
                    ->selectRaw('COUNT(*) total,SUM(user_id=?) personal', [$u['id']])
                    ->where('code', $code)
                    ->where('booking_id', '<>', $id)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $usage = $q->first(null, false);
                if ($promo['usage_limit'] > 0 && $usage['total'] >= $promo['usage_limit']
                    || $usage['personal'] >= $promo['per_user_limit']) {
                    throw new \DomainException('تم الوصول لحد استخدام الكوبون.');
                }
                $discount = $promo['discount_type'] === 'percent' ? $base * (float) $promo['discount_value'] /
                    100 : (float) $promo['discount_value'];
                if ($promo['max_discount'] > 0) {
                    $discount = min($discount, (float) $promo['max_discount']);
                }
                $discount = min($base, round($discount, 2));
            }
            $event = 'redeemed-'.$id;

            $q = $connection->table('loyalty_ledger')
                ->selectRaw('COALESCE(SUM(points),0)')
                ->where('user_id', $u['id'])
                ->where('event_key', '<>', $event)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ($points > (int) (array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('رصيد النقاط لا يكفي.');
            }
            $rate = max(1, $this->bookingLifecycleService->serviceSetting('points_per_sar'));
            $credit = min($base - $discount, round($points / $rate, 2));
            $used = (int) ceil($credit * $rate);
            if ($used > $points) {
                $used = $points;
            }
            $connection->table('promo_redemptions')
                ->where('booking_id', $id)
                ->delete();
            if ($code !== '') {
                $connection->table('promo_redemptions')
                    ->insert([
                        'code' => $code,
                        'booking_id' => $id,
                        'user_id' => $u['id'],
                        'amount' => $discount,
                    ]);
            }
            $connection->table('loyalty_ledger')
                ->where('event_key', $event)
                ->delete();
            if ($used > 0) {
                $connection->table('loyalty_ledger')
                    ->insert([
                        'user_id' => $u['id'],
                        'booking_id' => $id,
                        'event_key' => $event,
                        'points' => -$used,
                        'details' => 'استبدال نقاط للطلب',
                    ]);
            }
            $total = round($base - $discount - $credit, 2);
            $result = $total < $previousTotal - 0.005
                ? 'applied'
                : ($total > $previousTotal + 0.005 ? 'removed' : 'unchanged');
            $connection->table('bookings')
                ->where('id', $id)
                ->update([
                    'original_total' => $base,
                    'total' => $total,
                ]);
            $connection->table('payments')
                ->where('booking_id', $id)
                ->update([
                    'amount' => $total,
                ]);
            $this->bookingLifecycleService->bookingEvent(
                $id,
                'discount',
                'خصم كوبون SAR '.$discount.'، نقاط SAR '.$credit
            );
            $connection->commit();
            return $result;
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

    public function bookingDiscountForm(array $b): string
    {
        if ($b['status'] !== 'pending_payment') {
            return '';
        }

        return $this->views->make(
            'site.travel-discounts.booking-discount-form.box',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'b' => $b ?? null,
            ]
        )->render();
    }

    public function applyDiscount(): never
    {
        $user = $this->travelBookingService->requireUser();
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/my');
        }
        $this->portalLayoutService->checkCsrf();
        $id = (int) ($this->request->post('id') ?? 0);

        // Return to the same booking page after a rejected discount attempt.
        // The booking may have changed state since the payment form was rendered.
        $booking = $this->connection->table('bookings')
            ->select('reference_code')
            ->where('id', $id)
            ->where('user_id', $user['id'])
            ->first();
        $returnPath = $booking && ! empty($booking->reference_code)
            ? '/payment?ref='.rawurlencode((string) $booking->reference_code)
            : '/my';

        try {
            $result = $this->applyBookingDiscount($id, $this->request->post());
        } catch (\DomainException $e) {
            $english = $this->siteContextService->currentLanguage() === 'en';
            $this->siteContextService->flash(
                $english
                    ? 'The discount could not be applied because this booking is no longer awaiting payment, its hold expired, or the discount details are invalid. Refresh the booking and try again.'
                    : 'تعذر تطبيق الخصم لأن الحجز لم يعد بانتظار الدفع، أو انتهت مهلة الحجز، أو أن بيانات الخصم غير صالحة. حدّث صفحة الحجز ثم حاول مرة أخرى.',
                'error'
            );
            $this->travelBookingService->redirect($returnPath);
        }

        $english = $this->siteContextService->currentLanguage() === 'en';
        if ($result === 'none') {
            $this->siteContextService->flash(
                $english ? 'Enter a coupon code or loyalty points before applying a discount.' : 'اكتب كود خصم أو أدخل عدد النقاط قبل الضغط على تطبيق الخصم.',
                'error'
            );
        } else {
            $message = match ($result) {
                'removed' => $english ? 'The previous discount was removed.' : 'تمت إزالة الخصم السابق وإعادة الإجمالي إلى قيمته الأصلية.',
                'unchanged' => $english ? 'The discount was checked; the booking total did not change.' : 'تمت مراجعة الخصم، ولم يتغير إجمالي الحجز.',
                default => $english ? 'The discount was applied.' : 'تم تطبيق الخصم بنجاح.',
            };
            $this->siteContextService->flash($message);
        }
        $this->travelBookingService->redirect($returnPath);
    }
}
