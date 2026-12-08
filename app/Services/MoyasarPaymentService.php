<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

#[Scoped]
final class MoyasarPaymentService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly Session $session,
        private readonly Request $request,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly BookingConfirmationDeliveryService $bookingConfirmationDeliveryService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly PaymentMethodCatalogService $paymentMethods,
    ) {}

    public function createIntent(): JsonResponse
    {
        $this->checkCsrf();
        $bookingId = (int) $this->request->input('booking_id', 0);
        $userId = (int) $this->session->get('portal.user_id', 0);
        $findBooking = fn () => $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('b.*', 'o.kind')
            ->selectRaw('TIMESTAMPDIFF(SECOND, NOW(), b.hold_expires_at) AS hold_seconds_remaining')
            ->where('b.id', $bookingId)->where('b.user_id', $userId)->first();
        $booking = $findBooking();
        if ($booking && $booking->status === 'pending_payment' && empty($booking->hold_expires_at)) {
            $this->bookingLifecycleService->registerBookingHold($bookingId);
            $booking = $findBooking();
        }
        if ($booking && $booking->status === 'pending_payment') {
            $this->normalizeLegacyPaymentHold($bookingId);
            $booking = $findBooking();
        }
        if (! $booking || $booking->status !== 'pending_payment'
            || (int) ($booking->hold_seconds_remaining ?? 0) <= 0) {
            return response()->json(['message' => $this->message('الحجز انتهت مهلته. ارجع واختر العرض من جديد.',
                'This booking has expired. Please select the offer again.')], 409);
        }
        if ($booking->kind === 'flight' && $this->flightIsNoLongerAvailable($booking)) {
            return response()->json(['message' => $this->message('الرحلة لم تعد متاحة. ارجع للبحث واختر رحلة أخرى.',
                'This flight is no longer available. Please search again.')], 409);
        }
        if (! $this->configured()) {
            return response()->json(['message' => $this->message('الدفع الإلكتروني غير مفعّل بعد. أضف مفاتيح ميسر أولًا.',
                'Online payments are not configured yet. Add your Moyasar keys first.')], 503);
        }

        $currency = strtoupper((string) config('moyasar.currency', 'SAR'));
        $amount = (int) round((float) $booking->total * 100);
        if ($currency !== 'SAR' || $amount < 100) {
            return response()->json(['message' => $this->message('مبلغ الحجز أو العملة غير صالحين للدفع.',
                'The booking amount or currency is not valid for payment.')], 422);
        }

        $callbackUrl = rtrim($this->request->getSchemeAndHttpHost(), '/')
            .$this->siteContextService->url('/payment/return', ['ref' => $booking->reference_code]);
        try {
            $existing = $this->connection->table('payments')->where('booking_id', $bookingId)->first();
            if ($existing && $existing->provider === 'moyasar'
                && $existing->provider_status === 'intent_created'
                && $this->validPaymentId((string) $existing->idempotency_key)) {
                $oldIntent = Http::withBasicAuth((string) config('moyasar.secret_key'), '')
                    ->acceptJson()->timeout(15)->get('https://api.moyasar.com/v1/payment_intents/'
                        .rawurlencode((string) $existing->idempotency_key));
                if ($oldIntent->successful() && $oldIntent->json('status') === 'created'
                    && (int) $oldIntent->json('amount') === $amount
                    && strtoupper((string) $oldIntent->json('currency')) === $currency
                    && $oldIntent->json('description') === 'Wijha booking '.$booking->reference_code
                    && strtotime((string) $oldIntent->json('expires_at')) > time()) {
                    return response()->json([
                        'intent_id' => (string) $oldIntent->json('id'),
                        'client_secret' => (string) $oldIntent->json('client_secret'),
                        'amount' => $amount, 'currency' => $currency,
                        'description' => 'Wijha booking '.$booking->reference_code,
                        'callback_url' => $callbackUrl,
                        'publishable_key' => (string) config('moyasar.publishable_key'),
                        'hold_seconds_remaining' => max(0, (int) ($booking->hold_seconds_remaining ?? 0)),
                    ]);
                }
            }
            $response = Http::withBasicAuth((string) config('moyasar.secret_key'), '')
                ->acceptJson()->asJson()->timeout(20)
                ->post('https://api.moyasar.com/v1/payment_intents', [
                    'amount' => $amount,
                    'currency' => $currency,
                    'description' => 'Wijha booking '.$booking->reference_code,
                    'callback_url' => $callbackUrl,
                ]);
            if (! $response->successful() || ! $response->json('id') || ! $response->json('client_secret')
                || (int) $response->json('amount') !== $amount
                || strtoupper((string) $response->json('currency')) !== $currency
                || $response->json('description') !== 'Wijha booking '.$booking->reference_code) {
                logger()->error('Moyasar intent creation failed', ['status' => $response->status(),
                    'response' => $response->json()]);
                return response()->json(['message' => $this->message('تعذر بدء عملية الدفع. حاول مرة أخرى.',
                    'Could not start the payment. Please try again.')], 502);
            }

            $this->connection->table('payments')->where('booking_id', $bookingId)->update([
                'provider' => 'moyasar',
                'method' => 'card',
                'amount' => number_format($amount / 100, 2, '.', ''),
                'status' => 'pending',
                'provider_reference' => null,
                'provider_status' => 'intent_created',
                'idempotency_key' => (string) $response->json('id'),
                'paid_at' => null,
            ]);
            // Creating or retrying a Moyasar intent must never extend the booking hold.
            $remaining = max(0, (int) $this->connection->table('bookings')->where('id', $bookingId)
                ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, NOW(), hold_expires_at), 0), 0) AS seconds_left')
                ->value('seconds_left'));

            return response()->json([
                'intent_id' => (string) $response->json('id'),
                'client_secret' => (string) $response->json('client_secret'),
                'amount' => $amount,
                'currency' => $currency,
                'description' => 'Wijha booking '.$booking->reference_code,
                'callback_url' => $callbackUrl,
                'publishable_key' => (string) config('moyasar.publishable_key'),
                'hold_seconds_remaining' => $remaining,
            ]);
        } catch (\Throwable $error) {
            logger()->error('Moyasar intent request failed', ['message' => $error->getMessage()]);
            return response()->json(['message' => $this->message('تعذر الاتصال بميسر. حاول مرة أخرى.',
                'Could not connect to Moyasar. Please try again.')], 502);
        }
    }

    public function recordPayment(): JsonResponse
    {
        $this->checkCsrf();
        $bookingId = (int) $this->request->input('booking_id', 0);
        $paymentId = trim((string) $this->request->input('payment_id', ''));
        $userId = (int) $this->session->get('portal.user_id', 0);
        $booking = $this->connection->table('bookings')->where('id', $bookingId)
            ->where('user_id', $userId)->first();
        if (! $booking || ! $this->validPaymentId($paymentId)) {
            return response()->json(['message' => 'Invalid payment reference.'], 422);
        }

        $payment = $this->fetchPayment($paymentId);
        if (! $this->matchesBooking($payment, $booking)) {
            return response()->json(['message' => $this->message('تعذر مطابقة عملية الدفع مع الحجز.',
                'The payment could not be matched to this booking.')], 422);
        }
        $this->storeProviderPayment($bookingId, $payment);
        $paid = $this->completeIfPaid($payment, $booking);

        return response()->json(['status' => $paid ? 'paid' : (string) ($payment['status'] ?? 'pending')]);
    }

    public function returnFromMoyasar(): Response
    {
        $reference = trim((string) $this->request->query('ref', ''));
        $paymentId = trim((string) $this->request->query('id', ''));
        $booking = $this->connection->table('bookings')->where('reference_code', $reference)->first();
        if (! $booking || (int) $booking->user_id !== (int) $this->session->get('portal.user_id', 0)
            || ! $this->validPaymentId($paymentId)) {
            abort(404);
        }

        try {
            $payment = $this->fetchPayment($paymentId);
            if (! $this->matchesBooking($payment, $booking)) {
                throw new \DomainException('Moyasar payment does not match the booking.');
            }
            $this->storeProviderPayment((int) $booking->id, $payment);
            if ($this->completeIfPaid($payment, $booking)) {
                $this->siteContextService->flash($this->message('تم الدفع وتأكيد الحجز بنجاح.',
                    'Payment completed and booking confirmed.'));
                return redirect($this->siteContextService->url('/confirmation', ['ref' => $reference]));
            }
            $this->siteContextService->flash($this->message('لم يكتمل الدفع. يمكنك المحاولة مرة أخرى.',
                'Payment was not completed. You can try again.'), 'error');
        } catch (\Throwable $error) {
            logger()->warning('Moyasar return verification failed', ['payment_id' => $paymentId,
                'message' => $error->getMessage()]);
            $this->siteContextService->flash($this->message('لم نتمكن من تأكيد الدفع بعد. حدّث الصفحة أو تواصل معنا.',
                'We could not confirm the payment yet. Refresh the page or contact support.'), 'error');
        }

        return redirect($this->siteContextService->url('/payment', ['ref' => $reference]));
    }

    public function webhook(): Response
    {
        $configuredSecret = (string) config('moyasar.webhook_secret', '');
        $payload = $this->request->json()->all();
        $receivedSecret = (string) ($payload['secret_token'] ?? '');
        if ($configuredSecret === '' || $receivedSecret === '' || ! hash_equals($configuredSecret, $receivedSecret)) {
            return response('Unauthorized', 401);
        }
        if (($payload['type'] ?? '') === 'webhook_verification') {
            $webhookId = (string) ($payload['data']['webhook_id'] ?? '');
            $verificationCode = (string) ($payload['data']['verification_code'] ?? '');
            $secretKey = (string) config('moyasar.secret_key', '');

            if (! preg_match('/^[a-f0-9-]{30,40}$/i', $webhookId)
                || ! preg_match('/^[0-9]{6}$/', $verificationCode)
                || $secretKey === '') {
                return response('Invalid verification event', 422);
            }

            try {
                $verification = Http::withBasicAuth($secretKey, '')
                    ->acceptJson()->timeout(15)
                    ->post('https://api.moyasar.com/v1/webhooks/'.rawurlencode($webhookId).'/verify', [
                        'code' => $verificationCode,
                    ]);

                if (! $verification->successful()) {
                    logger()->error('Moyasar webhook verification failed', [
                        'status' => $verification->status(),
                        'webhook_id' => $webhookId,
                    ]);

                    return response('Webhook verification failed', 502);
                }

                return response('OK', 200);
            } catch (\Throwable $error) {
                logger()->error('Moyasar webhook verification request failed', [
                    'webhook_id' => $webhookId,
                    'message' => $error->getMessage(),
                ]);

                return response('Retry', 502);
            }
        }
        $eventId = (string) ($payload['id'] ?? '');
        $paymentId = (string) ($payload['data']['id'] ?? '');
        if ($eventId === '' || ! $this->validPaymentId($paymentId)) {
            return response('Invalid event', 422);
        }

        try {
            $payment = $this->fetchPayment($paymentId);
            $reference = $this->referenceFromDescription((string) ($payment['description'] ?? ''));
            $booking = $reference !== ''
                ? $this->connection->table('bookings')->where('reference_code', $reference)->first()
                : null;
            if (! $booking || ! $this->matchesBooking($payment, $booking)) {
                return response('Payment does not match a booking', 422);
            }

            $this->connection->beginTransaction();
            $inserted = $this->connection->table('payment_provider_events')->insertOrIgnore([
                'provider' => 'moyasar', 'event_id' => $eventId,
                'event_type' => (string) ($payload['type'] ?? ''), 'provider_reference' => $paymentId,
                'payload_hash' => hash('sha256', $this->request->getContent()),
                'received_at' => now(), 'processed_at' => now(),
            ]);
            if ($inserted) {
                $this->storeProviderPayment((int) $booking->id, $payment);
                $this->completeIfPaid($payment, $booking);
            }
            $this->connection->commit();
            return response('OK', 200);
        } catch (\Throwable $error) {
            if ($this->connection->transactionLevel() > 0) {
                $this->connection->rollBack();
            }
            logger()->error('Moyasar webhook processing failed', ['event_id' => $eventId,
                'message' => $error->getMessage()]);
            return response('Retry', 500);
        }
    }

    private function fetchPayment(string $paymentId): array
    {
        if (! $this->configured()) {
            throw new \RuntimeException('Moyasar is not configured.');
        }
        $response = Http::withBasicAuth((string) config('moyasar.secret_key'), '')
            ->acceptJson()->timeout(20)->get('https://api.moyasar.com/v1/payments/'.rawurlencode($paymentId));
        if (! $response->successful() || ! is_array($response->json())) {
            throw new \RuntimeException('Moyasar could not verify this payment.');
        }
        return $response->json();
    }

    private function matchesBooking(array $payment, object $booking): bool
    {
        return ($payment['description'] ?? '') === 'Wijha booking '.$booking->reference_code
            && (int) ($payment['amount'] ?? 0) === (int) round((float) $booking->total * 100)
            && strtoupper((string) ($payment['currency'] ?? '')) === strtoupper((string) config('moyasar.currency', 'SAR'))
            && ($payment['source']['type'] ?? '') === 'creditcard';
    }

    private function flightIsNoLongerAvailable(object $booking): bool
    {
        $snapshot = json_decode((string) ($booking->flight_details ?? ''), true) ?: [];
        $legs = $snapshot['legs'] ?? [];
        if (! is_array($legs) || $legs === []) {
            $legs = [['offer_id' => $booking->offer_id, 'date' => $booking->travel_date]];
        }
        foreach ($legs as $leg) {
            $offer = $this->connection->table('offers')->where('id', (int) ($leg['offer_id'] ?? 0))
                ->where('kind', 'flight')->where('active', 1)->first();
            if (! $offer || ! $this->flightScheduleService->isAvailable((array) $offer,
                (string) ($leg['date'] ?? ''))) {
                return true;
            }
        }
        return false;
    }

    private function completeIfPaid(array $payment, object $booking): bool
    {
        if (! in_array(($payment['status'] ?? ''), ['paid', 'captured'], true)) {
            return false;
        }
        $id = (int) $booking->id;
        $this->connection->beginTransaction();
        try {
            $locked = $this->connection->table('bookings')->where('id', $id)->lockForUpdate()->first();
            if (! $locked || ! in_array($locked->status, ['pending_payment', 'paid'], true)) {
                $this->connection->commit();
                return $locked?->status === 'paid';
            }
            if ($locked->status === 'paid') {
                $this->connection->commit();
                return true;
            }
            $this->connection->table('bookings')->where('id', $id)->update(['status' => 'paid']);
            $this->connection->table('payments')->where('booking_id', $id)->update([
                'provider' => 'moyasar', 'method' => $this->paymentMethod($payment), 'provider_reference' => (string) $payment['id'],
                'provider_status' => 'paid', 'status' => 'paid',
                'card_last4' => preg_match('/([0-9]{4})\s*$/', (string) ($payment['source']['number'] ?? ''), $m)
                    ? $m[1] : null,
                'paid_at' => now(),
            ]);
            $this->bookingLifecycleService->bookingPaidExtras($id);
            $this->connection->commit();
            try {
                $this->bookingConfirmationDeliveryService->deliver($id);
            } catch (\Throwable $emailError) {
                // Email problems must not turn an already-approved payment into a failed return.
                logger()->error('Paid booking confirmation could not be delivered immediately.', [
                    'booking_id' => $id,
                    'message' => $emailError->getMessage(),
                ]);
            }
            return true;
        } catch (\Throwable $error) {
            $this->connection->rollBack();
            throw $error;
        }
    }

    /** Correct old records extended by the former fixed 60-minute intent logic once. */
    private function normalizeLegacyPaymentHold(int $bookingId): void
    {
        $minutes = max(5, min(120, (int) $this->bookingLifecycleService->serviceSetting('hold_minutes')));
        $seconds = (int) $this->connection->table('bookings')->where('id', $bookingId)
            ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, NOW(), hold_expires_at), 0), 0) AS seconds_left')
            ->value('seconds_left');
        if ($seconds > $minutes * 60) {
            $this->connection->table('bookings')->where('id', $bookingId)->where('status', 'pending_payment')
                ->update(['hold_expires_at' => $this->connection->raw("DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE)")]);
        }
    }

    private function storeProviderPayment(int $bookingId, array $payment): void
    {
        $providerStatus = (string) ($payment['status'] ?? 'unknown');
        $recordStatus = match ($providerStatus) {
            'paid', 'captured' => 'paid',
            'failed', 'voided', 'expired' => 'failed',
            'refunded' => 'refunded',
            default => 'pending',
        };
        $changes = [
            'provider' => 'moyasar',
            'method' => $this->paymentMethod($payment),
            'provider_reference' => (string) ($payment['id'] ?? ''),
            'provider_status' => $providerStatus,
            'status' => $recordStatus,
        ];
        if ($recordStatus === 'paid') {
            $changes['paid_at'] = now();
        }
        $this->connection->table('payments')->where('booking_id', $bookingId)->update($changes);
    }

    private function checkCsrf(): void
    {
        $token = (string) $this->request->input('csrf', '');
        abort_unless($token !== '' && hash_equals($this->siteContextService->csrf(), $token), 419);
    }

    private function configured(): bool
    {
        return (bool) config('moyasar.enabled') && (string) config('moyasar.publishable_key') !== ''
            && (string) config('moyasar.secret_key') !== ''
            && (bool) $this->paymentMethods->findEnabled('visa');
    }

    private function validPaymentId(string $id): bool
    {
        return (bool) preg_match('/^[a-f0-9-]{30,40}$/i', $id);
    }

    private function paymentMethod(array $payment): string
    {
        $company = strtolower((string) ($payment['source']['company'] ?? ''));

        return match ($company) {
            'mada' => 'mada',
            'visa' => 'visa',
            'master', 'mastercard' => 'mastercard',
            default => 'card',
        };
    }

    private function referenceFromDescription(string $description): string
    {
        return str_starts_with($description, 'Wijha booking ')
            ? substr($description, strlen('Wijha booking ')) : '';
    }

    private function message(string $ar, string $en): string
    {
        return $this->siteContextService->currentLanguage() === 'en' ? $en : $ar;
    }
}
