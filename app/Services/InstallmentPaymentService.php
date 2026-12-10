<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

#[Scoped]
final class InstallmentPaymentService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly Session $session,
        private readonly Request $request,
        private readonly SiteContextService $siteContextService,
        private readonly PaymentMethodCatalogService $paymentMethods,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly BookingConfirmationDeliveryService $bookingConfirmationDeliveryService,
        private readonly FlightScheduleService $flightScheduleService,
    ) {}

    public function available(string $provider): bool
    {
        if (! in_array($provider, ['tabby', 'tamara'], true)
            || ! $this->paymentMethods->findEnabled($provider)) {
            return false;
        }

        $config = config('installment_payments.'.$provider, []);
        if (empty($config['enabled'])) {
            return false;
        }

        return $provider === 'tabby'
            ? (trim((string) ($config['secret_key'] ?? '')) !== ''
                && trim((string) ($config['merchant_code'] ?? '')) !== ''
                && trim((string) ($config['webhook_header'] ?? '')) !== ''
                && trim((string) ($config['webhook_secret'] ?? '')) !== '')
            : (trim((string) ($config['api_token'] ?? '')) !== ''
                && trim((string) ($config['notification_token'] ?? '')) !== '');
    }

    public function start(string $provider): Response
    {
        abort_unless(in_array($provider, ['tabby', 'tamara'], true), 404);
        $this->checkCsrf();

        $reference = trim((string) $this->request->input('ref', ''));
        $booking = $this->bookingByReference($reference);
        if (! $booking || (int) $booking->user_id !== (int) $this->session->get('portal.user_id', 0)) {
            abort(404);
        }
        if ($booking->status === 'paid') {
            return redirect($this->siteContextService->url('/confirmation', ['ref' => $reference]));
        }
        if ($booking->status !== 'pending_payment' || (int) $booking->hold_seconds_remaining <= 0) {
            return $this->failBack($reference, 'انتهت مهلة الحجز. اختر العرض من جديد.',
                'The booking has expired. Please choose the offer again.');
        }
        if ($booking->kind === 'flight' && $this->flightIsUnavailable($booking)) {
            return $this->failBack($reference, 'الرحلة لم تعد متاحة. اختر رحلة أخرى.',
                'This flight is no longer available. Choose another flight.');
        }
        if (! $this->available($provider)) {
            logger()->warning('Installment provider is not configured.', ['provider' => $provider]);
            return $this->failBack($reference, 'طريقة التقسيط غير مفعّلة أو مفاتيحها غير مكتملة.',
                'This installment method is not enabled or its credentials are incomplete.');
        }

        $amount = number_format((float) $booking->total, 2, '.', '');
        if ((float) $amount <= 0 || strtoupper((string) config('moyasar.currency', 'SAR')) !== 'SAR') {
            return $this->failBack($reference, 'عملة أو مبلغ الحجز غير صالحين.',
                'The booking currency or amount is invalid.');
        }

        $existing = $this->connection->table('payments')->where('booking_id', $booking->id)->first();
        if ($existing && $existing->status === 'paid') {
            return redirect($this->siteContextService->url('/confirmation', ['ref' => $reference]));
        }
        if ($existing && $existing->provider_status === 'checkout_created'
            && ! empty($existing->provider_checkout_url)
            && strtotime((string) $existing->provider_checkout_expires_at) > time()) {
            if ($existing->provider === $provider) {
                return redirect()->away((string) $existing->provider_checkout_url);
            }
            return $this->failBack($reference, 'لديك عملية تقسيط مفتوحة. أكملها أو انتظر انتهاءها قبل اختيار مزود آخر.',
                'An installment checkout is already open. Complete it or wait for it to expire before choosing another provider.');
        }
        if ($existing && $existing->provider_status === 'creating') {
            return $this->failBack($reference, 'جاري تجهيز جلسة الدفع. انتظر لحظات ثم أعد المحاولة.',
                'The payment session is being prepared. Wait a moment and try again.');
        }

        if ($provider === 'tabby') {
            foreach (['tabby_city', 'tabby_address', 'tabby_zip'] as $field) {
                if (trim((string) $this->request->input($field, '')) === '') {
                    return $this->failBack($reference, 'أكمل المدينة والعنوان والرمز البريدي للمتابعة مع تابي.',
                        'Enter your city, address and postal code to continue with Tabby.');
                }
            }
        }

        // Reserve this booking's single payment row before the remote request to prevent parallel checkouts.
        $this->connection->table('payments')->where('booking_id', $booking->id)->update([
            'provider' => $provider,
            'method' => $provider,
            'amount' => $amount,
            'status' => 'pending',
            'provider_reference' => null,
            'provider_status' => 'creating',
            'provider_checkout_url' => null,
            'provider_checkout_expires_at' => null,
            'idempotency_key' => hash('sha256', $provider.'|'.$reference.'|'.now()->timestamp.'|'.random_int(1000, 9999999)),
            'paid_at' => null,
        ]);

        try {
            $responseData = $provider === 'tabby'
                ? $this->createTabbySession($booking)
                : $this->createTamaraSession($booking);

            if (empty($responseData['checkout_url']) || ! $this->safeCheckoutUrl($responseData['checkout_url'])) {
                throw new \RuntimeException('The installment provider did not return a valid checkout URL.');
            }

            $this->connection->table('payments')->where('booking_id', $booking->id)->where('provider', $provider)->update([
                'provider_reference' => (string) $responseData['provider_reference'],
                'idempotency_key' => (string) ($responseData['session_id'] ?? $responseData['provider_reference']),
                'provider_status' => 'checkout_created',
                'provider_checkout_url' => (string) $responseData['checkout_url'],
                'provider_checkout_expires_at' => now()->addMinutes((int) $responseData['expires_minutes']),
            ]);

            return redirect()->away((string) $responseData['checkout_url']);
        } catch (\Throwable $error) {
            $this->connection->table('payments')->where('booking_id', $booking->id)->where('provider', $provider)->update([
                'status' => 'failed', 'provider_status' => 'session_creation_failed',
                'provider_checkout_url' => null, 'provider_checkout_expires_at' => null,
            ]);
            logger()->error('Installment checkout session creation failed.', [
                'provider' => $provider, 'booking_reference' => $reference,
                'message' => $error->getMessage(),
            ]);

            return $this->failBack($reference, 'تعذر بدء الدفع بالتقسيط. راجع بيانات العميل ومفاتيح المزود ثم حاول مرة أخرى.',
                'Could not start installment checkout. Check the customer details and provider credentials, then try again.');
        }
    }

    public function returnFromProvider(string $provider): Response
    {
        abort_unless(in_array($provider, ['tabby', 'tamara'], true), 404);
        $reference = trim((string) $this->request->query('ref', ''));
        $booking = $this->bookingByReference($reference);
        $expectedState = $this->callbackState($provider, $reference);
        $receivedState = (string) $this->request->query('state', '');
        if (! $booking || (int) $booking->user_id !== (int) $this->session->get('portal.user_id', 0)
            || $receivedState === '' || ! hash_equals($expectedState, $receivedState)) {
            abort(404);
        }

        $paymentRow = $this->connection->table('payments')->where('booking_id', $booking->id)
            ->where('provider', $provider)->first();
        if (! $paymentRow || empty($paymentRow->provider_reference) || ! $this->available($provider)) {
            return $this->failBack($reference, 'لم نجد عملية دفع صالحة لهذا الحجز.',
                'No valid payment attempt was found for this booking.');
        }

        try {
            $payment = $provider === 'tabby'
                ? $this->fetchTabbyPayment((string) $paymentRow->provider_reference)
                : $this->fetchTamaraOrder((string) $paymentRow->provider_reference);
            if (! $this->matchesProviderOrder($provider, $payment, $booking, $paymentRow)) {
                throw new \DomainException('Provider amount, currency, or booking reference did not match.');
            }
            if ($provider === 'tamara') {
                $payment = $this->authorizeTamaraIfNeeded((string) $paymentRow->provider_reference, $payment);
            }
            $this->applyVerifiedPayment($provider, $payment, $booking, $paymentRow);
        } catch (\Throwable $error) {
            logger()->warning('Installment payment return could not be verified.', [
                'provider' => $provider, 'booking_reference' => $reference,
                'message' => $error->getMessage(),
            ]);
            $this->siteContextService->flash($this->message('تعذر التحقق من نتيجة الدفع الآن. لم نؤكد الحجز قبل التحقق من المزود.',
                'We could not verify the payment yet. The booking will not be confirmed until the provider verifies it.'), 'error');
            return redirect($this->siteContextService->url('/payment', ['ref' => $reference]));
        }

        $fresh = $this->connection->table('bookings')->where('id', $booking->id)->first();
        if ($fresh && $fresh->status === 'paid') {
            $this->siteContextService->flash($this->message('تم اعتماد الدفع وتأكيد الحجز.',
                'Payment was verified and the booking is confirmed.'));
            return redirect($this->siteContextService->url('/confirmation', ['ref' => $reference]));
        }
        return $this->failBack($reference, 'لم يكتمل الدفع. يمكنك المحاولة مرة أخرى قبل انتهاء مهلة الحجز.',
            'Payment was not completed. You can try again before the booking hold expires.');
    }

    public function tabbyWebhook(): Response
    {
        $cfg = config('installment_payments.tabby', []);
        $headerName = (string) ($cfg['webhook_header'] ?? '');
        $secret = (string) ($cfg['webhook_secret'] ?? '');
        $received = $headerName !== '' ? (string) $this->request->header($headerName, '') : '';
        if ($secret === '' || $received === '' || ! hash_equals($secret, $received)) {
            return response('Unauthorized', 401);
        }
        $payload = $this->request->json()->all();
        $paymentId = (string) ($payload['id'] ?? $payload['payment']['id'] ?? '');
        if (! $this->validUuid($paymentId)) {
            return response('Invalid payment', 422);
        }
        return $this->processWebhook('tabby', $paymentId, $payload);
    }

    public function tamaraWebhook(): Response
    {
        $cfg = config('installment_payments.tamara', []);
        $token = trim((string) $this->request->query('tamaraToken', ''));
        if ($token === '') {
            $token = trim(str_replace('Bearer ', '', (string) $this->request->header('Authorization', '')));
        }
        if (! $this->validTamaraWebhookToken($token, (string) ($cfg['notification_token'] ?? ''))) {
            return response('Unauthorized', 401);
        }
        $payload = $this->request->json()->all();
        $orderId = (string) ($payload['order_id'] ?? $payload['data']['order_id'] ?? '');
        if (! $this->validUuid($orderId)) {
            return response('Invalid order', 422);
        }
        return $this->processWebhook('tamara', $orderId, $payload);
    }

    /** Capture the merchant's funds only after the travel service has been fulfilled. */
    public function captureAfterFulfillment(string $reference): array
    {
        $booking = $this->connection->table('bookings as b')->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('b.*', 'o.title')->where('b.reference_code', $reference)->first();
        if (! $booking || $booking->status !== 'paid') {
            throw new \DomainException('Only a paid booking can be captured.');
        }
        $paymentRow = $this->connection->table('payments')->where('booking_id', $booking->id)
            ->whereIn('provider', ['tabby', 'tamara'])->first();
        if (! $paymentRow || empty($paymentRow->provider_reference)) {
            throw new \DomainException('No Tabby or Tamara order is linked to this booking.');
        }
        $provider = (string) $paymentRow->provider;
        if (! $this->available($provider)) {
            throw new \DomainException('The provider credentials are not configured.');
        }

        $remote = $provider === 'tabby'
            ? $this->fetchTabbyPayment((string) $paymentRow->provider_reference)
            : $this->fetchTamaraOrder((string) $paymentRow->provider_reference);
        if (! $this->matchesProviderOrder($provider, $remote, $booking, $paymentRow)) {
            throw new \DomainException('Provider order details do not match the booking.');
        }
        $status = $provider === 'tabby'
            ? strtoupper((string) ($remote['status'] ?? ''))
            : strtolower(str_replace([' ', '-'], '_', (string) ($remote['status'] ?? '')));
        if (($provider === 'tabby' && $status === 'CLOSED')
            || ($provider === 'tamara' && $status === 'fully_captured')) {
            $this->markCaptured($booking->id, $status);
            return ['provider' => $provider, 'status' => 'captured', 'reference' => $reference];
        }
        if (($provider === 'tabby' && $status !== 'AUTHORIZED')
            || ($provider === 'tamara' && ! in_array($status, ['authorised', 'authorized'], true))) {
            throw new \DomainException('The provider order is not in an authorised, capturable state.');
        }

        $amount = number_format((float) $booking->total, 2, '.', '');
        $base = rtrim((string) config('installment_payments.'.$provider.'.base_url'), '/');
        if ($provider === 'tabby') {
            $response = Http::withToken((string) config('installment_payments.tabby.secret_key'))
                ->acceptJson()->asJson()->timeout(25)
                ->post($base.'/api/v2/payments/'.rawurlencode((string) $paymentRow->provider_reference).'/captures', [
                    'amount' => $amount, 'reference_id' => 'fulfillment-'.$reference,
                    'tax_amount' => '0.00', 'shipping_amount' => '0.00', 'discount_amount' => '0.00',
                    'items' => [[
                        'reference_id' => $reference,
                        'title' => mb_substr((string) ($booking->title ?? 'Wijha travel booking'), 0, 255),
                        'description' => 'Fulfilled digital travel reservation', 'quantity' => 1,
                        'unit_price' => $amount, 'discount_amount' => '0.00', 'category' => 'Travel',
                    ]],
                ]);
        } else {
            $currency = ['amount' => $amount, 'currency' => 'SAR'];
            $response = Http::withToken((string) config('installment_payments.tamara.api_token'))
                ->acceptJson()->asJson()->timeout(25)
                ->post($base.'/payments/capture', [
                    'order_id' => (string) $paymentRow->provider_reference,
                    'total_amount' => $currency,
                    'shipping_info' => ['shipped_at' => now()->utc()->toIso8601String(),
                        'shipping_company' => 'Digital ticket delivery', 'tracking_number' => $reference],
                    'shipping_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                    'tax_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                    'discount_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                    'items' => [[
                        'reference_id' => $reference, 'type' => 'Digital',
                        'name' => mb_substr((string) ($booking->title ?? 'Wijha flight booking'), 0, 255),
                        'sku' => $reference, 'quantity' => 1, 'total_amount' => $currency,
                        'unit_price' => $currency,
                    ]],
                ]);
        }

        if (! $response->successful()) {
            throw new \RuntimeException(ucfirst($provider).' capture returned HTTP '.$response->status().'.');
        }
        $verified = $provider === 'tabby'
            ? $this->fetchTabbyPayment((string) $paymentRow->provider_reference)
            : $this->fetchTamaraOrder((string) $paymentRow->provider_reference);
        $verifiedStatus = $provider === 'tabby'
            ? strtoupper((string) ($verified['status'] ?? ''))
            : strtolower(str_replace([' ', '-'], '_', (string) ($verified['status'] ?? '')));
        if (! $this->matchesProviderOrder($provider, $verified, $booking, $paymentRow)
            || !(($provider === 'tabby' && $verifiedStatus === 'CLOSED')
                || ($provider === 'tamara' && $verifiedStatus === 'fully_captured'))) {
            throw new \RuntimeException(ucfirst($provider).' did not confirm full capture.');
        }
        $this->markCaptured($booking->id, $verifiedStatus);
        return ['provider' => $provider, 'status' => 'captured', 'reference' => $reference];
    }

    private function markCaptured(int $bookingId, string $providerStatus): void
    {
        $this->connection->table('payments')->where('booking_id', $bookingId)->update([
            'provider_status' => strtolower($providerStatus),
        ]);
    }

    private function processWebhook(string $provider, string $remoteId, array $payload): Response
    {
        try {
            $paymentRow = $this->connection->table('payments')->where('provider', $provider)
                ->where('provider_reference', $remoteId)->first();
            if (! $paymentRow) {
                return response('Payment not found', 404);
            }
            $booking = $this->connection->table('bookings')->where('id', $paymentRow->booking_id)->first();
            if (! $booking) {
                return response('Booking not found', 404);
            }
            $verified = $provider === 'tabby'
                ? $this->fetchTabbyPayment($remoteId)
                : $this->fetchTamaraOrder($remoteId);
            if (! $this->matchesProviderOrder($provider, $verified, $booking, $paymentRow)) {
                return response('Payment does not match booking', 422);
            }
            if ($provider === 'tamara') {
                $verified = $this->authorizeTamaraIfNeeded($remoteId, $verified);
            }

            $eventId = (string) ($payload['event_id'] ?? $payload['idempotency_key'] ?? '');
            if ($eventId === '') {
                $eventId = hash('sha256', $this->request->getContent());
            }
            $this->connection->beginTransaction();
            $inserted = $this->connection->table('payment_provider_events')->insertOrIgnore([
                'provider' => $provider, 'event_id' => mb_substr($eventId, 0, 190),
                'event_type' => (string) ($payload['event_type'] ?? $payload['type'] ?? $verified['status'] ?? ''),
                'provider_reference' => $remoteId,
                'payload_hash' => hash('sha256', $this->request->getContent()),
                'received_at' => now(), 'processed_at' => null,
            ]);
            if ($inserted) {
                $this->applyVerifiedPayment($provider, $verified, $booking, $paymentRow);
                $this->connection->table('payment_provider_events')->where('provider', $provider)
                    ->where('event_id', mb_substr($eventId, 0, 190))->update(['processed_at' => now()]);
            }
            $this->connection->commit();
            return response('OK', 200);
        } catch (\Throwable $error) {
            if ($this->connection->transactionLevel() > 0) {
                $this->connection->rollBack();
            }
            logger()->error('Installment webhook processing failed.', [
                'provider' => $provider, 'remote_id' => $remoteId, 'message' => $error->getMessage(),
            ]);
            return response('Retry', 500);
        }
    }

    private function createTabbySession(object $booking): array
    {
        $cfg = config('installment_payments.tabby');
        $amount = number_format((float) $booking->total, 2, '.', '');
        $name = trim((string) $booking->contact_name);
        $phone = $this->tabbyPhone((string) $booking->contact_phone);
        $snapshot = json_decode((string) ($booking->flight_details ?? ''), true) ?: [];
        $isHotel = ($booking->kind ?? '') === 'hotel';
        $hotelRooms = $isHotel ? $this->hotelRoomsFromSnapshot($snapshot) : [];
        $description = $isHotel ? 'Wijha hotel booking ' : 'Wijha flight booking ';
        $title = $isHotel
            ? $this->hotelOrderTitle($hotelRooms, (string) ($booking->title ?? 'Wijha hotel booking'))
            : (string) ($booking->title ?? 'Wijha flight booking');
        $refundable = $isHotel
            ? $this->hotelIsRefundable($hotelRooms)
            : $this->fareIsRefundable($this->flightLegs($booking)[0]['fare'] ?? []);
        $itemDescription = $this->tabbyItemDescription($booking, $isHotel, $hotelRooms, $refundable);
        $city = trim((string) $this->request->input('tabby_city'));
        $address = trim((string) $this->request->input('tabby_address'));
        $zip = trim((string) $this->request->input('tabby_zip'));
        $state = $this->callbackState('tabby', (string) $booking->reference_code);
        $urls = $this->merchantUrls('tabby', (string) $booking->reference_code, $state);
        $payload = [
            'payment' => [
                'amount' => $amount,
                'currency' => 'SAR',
                'description' => $description.$booking->reference_code,
                'buyer' => ['name' => $name, 'email' => (string) $booking->contact_email, 'phone' => $phone],
                'shipping_address' => ['city' => $city, 'address' => $address, 'zip' => $zip],
                'order' => [
                    'reference_id' => (string) $booking->reference_code,
                    'updated_at' => now()->utc()->toIso8601String(),
                    'tax_amount' => '0.00', 'shipping_amount' => '0.00', 'discount_amount' => '0.00',
                    'items' => [[
                        'reference_id' => (string) $booking->reference_code,
                        'title' => mb_substr($title, 0, 255),
                        'description' => mb_substr($itemDescription, 0, 255),
                        'quantity' => 1,
                        'unit_price' => $amount, 'discount_amount' => '0.00', 'category' => 'Travel',
                        'is_refundable' => $refundable,
                    ]],
                ],
                'buyer_history' => [
                    'registered_since' => date(DATE_ATOM, strtotime((string) ($booking->user_created_at ?? now()))),
                    'loyalty_level' => 0, 'wishlist_count' => 0,
                    'is_phone_number_verified' => false, 'is_email_verified' => false,
                ],
                'order_history' => $this->tabbyOrderHistory((int) $booking->user_id, (int) $booking->id),
                'meta' => ['customer' => (string) $booking->user_id, 'order_id' => (string) $booking->reference_code],
            ],
            'lang' => $this->siteContextService->currentLanguage() === 'en' ? 'en' : 'ar',
            'merchant_code' => (string) $cfg['merchant_code'],
            'merchant_urls' => $urls,
            'token' => null,
        ];
        if (! $isHotel) {
            $payload['payment']['attachment'] = [
                'body' => json_encode([
                    'flight_reservation_details' => $this->tabbyFlightReservationDetails($booking, $snapshot),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'content_type' => 'application/vnd.tabby.v1+json',
            ];
        }

        $response = Http::withToken((string) $cfg['secret_key'])->acceptJson()->asJson()->timeout(25)
            ->post(rtrim((string) $cfg['base_url'], '/').'/api/v2/checkout', $payload);
        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw new \RuntimeException('Tabby session request returned HTTP '.$response->status().'.');
        }
        if (($json['status'] ?? '') !== 'created') {
            $reason = (string) ($json['configuration']['products']['installments']['rejection_reason'] ?? 'not_available');
            throw new \DomainException('Tabby declined this booking: '.$reason);
        }
        $paymentId = (string) ($json['payment']['id'] ?? '');
        $sessionId = (string) ($json['id'] ?? '');
        $checkout = (string) ($json['configuration']['available_products']['installments'][0]['web_url'] ?? '');
        if (! $this->validUuid($paymentId) || ! $this->validUuid($sessionId) || $checkout === '') {
            throw new \RuntimeException('Tabby response is missing checkout details.');
        }
        return ['provider_reference' => $paymentId, 'session_id' => $sessionId,
            'checkout_url' => $checkout, 'expires_minutes' => 20];
    }

    private function createTamaraSession(object $booking): array
    {
        $cfg = config('installment_payments.tamara');
        $snapshot = json_decode((string) ($booking->flight_details ?? ''), true) ?: [];
        $isHotel = ($booking->kind ?? '') === 'hotel';
        $names = $this->connection->table('passengers')->where('booking_id', $booking->id)
            ->orderBy('id')->pluck('full_name')->all();
        $amount = number_format((float) $booking->total, 2, '.', '');
        $phone = $this->tamaraPhone((string) $booking->contact_phone);
        if (strlen($phone) < 8 || strlen($phone) > 13) {
            throw new \DomainException('Customer phone number is not valid for Tamara.');
        }
        [$firstName, $lastName] = $this->splitName((string) $booking->contact_name);
        $currency = ['amount' => $amount, 'currency' => 'SAR'];
        $state = $this->callbackState('tamara', (string) $booking->reference_code);
        $riskAssessment = $this->tamaraRiskAssessment($booking);
        $itemName = (string) ($booking->title ?? 'Wijha travel booking');
        $description = 'Wijha travel booking '.$booking->reference_code;

        if ($isHotel) {
            $hotelRooms = $this->hotelRoomsFromSnapshot($snapshot);
            if ($hotelRooms === []) {
                throw new \DomainException('Hotel stay details are missing for Tamara checkout.');
            }
            $firstHotel = $hotelRooms[0];
            $property = is_array($firstHotel['property'] ?? null) ? $firstHotel['property'] : [];
            [$hotelCity, $hotelCountry] = $this->tamaraHotelLocation(
                $booking,
                $property,
                (string) ($firstHotel['city'] ?? '')
            );
            $propertyDetails = json_decode((string) ($property['details'] ?? ''), true) ?: [];
            $hotelName = trim((string) ($propertyDetails['title_en'] ?? ''));
            if ($hotelName === '') {
                $hotelName = trim((string) ($propertyDetails['title'] ?? $firstHotel['title'] ??
                    $booking->title ?? 'Wijha hotel'));
            }
            $roomNames = array_values(array_unique(array_filter(array_map(
                static fn (array $room): string => trim((string) ($room['room_name'] ?? '')),
                $hotelRooms
            ))));
            $checkIn = (string) $booking->travel_date;
            $checkOut = (string) ($booking->end_date ?? '');
            if ($checkOut === '' || $checkOut <= $checkIn) {
                throw new \DomainException('Hotel check-out date must be after check-in.');
            }

            $hotelItinerary = [
                'checkin_date' => $this->tamaraDate($checkIn),
                'checkout_date' => $this->tamaraDate($checkOut),
                'number_of_guests' => max(1, (int) $booking->guests),
                'ticket_delivery_recipient' => (string) $booking->contact_email,
                'hotel_name' => mb_substr($hotelName, 0, 255),
                'hotel_city' => $hotelCity,
                'hotel_country' => $hotelCountry,
                'hotel_room_class' => mb_substr(implode(', ', $roomNames) ?: 'Standard', 0, 120),
                'is_refundable_booking' => $this->hotelIsRefundable($hotelRooms),
                'number_of_rooms' => max(1, array_sum(array_map(
                    static fn (array $room): int => max(0, (int) ($room['stay']['rooms'] ?? 0)),
                    $hotelRooms
                ))),
            ];
            $guestNames = [];
            foreach (array_slice($names, 0, 10) as $i => $guestName) {
                $guestNames['guest'.($i + 1).'_name'] = (string) $guestName;
            }
            if ($guestNames !== []) {
                $hotelItinerary['name_of_guests'] = $guestNames;
            }
            $riskAssessment['hotels_itinerary'] = $hotelItinerary;
            $itemName = $this->hotelOrderTitle($hotelRooms, $hotelName);
            $description = 'Wijha hotel booking '.$booking->reference_code;
        } else {
            $legs = $this->flightLegs($booking);
            if ($legs === []) {
                throw new \DomainException('The flight itinerary is incomplete.');
            }
            $first = $legs[0];
            $last = $legs[count($legs) - 1];
            $originCode = $this->airportCode($first['from'] ?? null);
            $destinationCode = $this->airportCode($last['to'] ?? null);
            $flightItinerary = [
                'origin' => $originCode, 'destination' => $destinationCode,
                'travel_type' => $this->isSaudiAirport($originCode) && $this->isSaudiAirport($destinationCode)
                    ? 'Domestic' : 'International',
                'trip_type' => count($legs) === 1 ? 'OneWay' : (count($legs) === 2 ? 'Return' : 'MultipleDestination'),
                'class' => $this->tamaraCabin((string) ($snapshot['travelers']['cabin'] ?? 'economy')),
                'carrier' => (string) ($first['airline'] ?? $first['airline_name'] ?? 'Airline'),
                'number_of_passengers' => max(1, (int) $booking->guests),
                'ticket_delivery_recipient' => (string) $booking->contact_email,
                'travel_date' => $this->tamaraDate((string) ($first['date'] ?? $booking->travel_date)),
                'is_refundable_booking' => $this->fareIsRefundable($first['fare'] ?? []),
            ];
            $passengerNames = [];
            foreach (array_slice($names, 0, 10) as $i => $passengerName) {
                $passengerNames['passenger'.($i + 1).'_name'] = (string) $passengerName;
            }
            if ($passengerNames !== []) {
                $flightItinerary['name_of_passengers'] = $passengerNames;
            }
            $riskAssessment['flights_itinerary'] = $flightItinerary;
            $itemName = (string) ($booking->title ?? 'Wijha flight booking');
            $description = 'Wijha flight booking '.$booking->reference_code;
        }

        $payload = [
            'total_amount' => $currency,
            'shipping_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
            'tax_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
            'order_reference_id' => (string) $booking->reference_code,
            'order_number' => (string) $booking->reference_code,
            'items' => [[
                'reference_id' => (string) $booking->reference_code,
                'name' => mb_substr($itemName, 0, 255),
                'sku' => (string) $booking->reference_code, 'quantity' => 1, 'type' => 'Digital',
                'total_amount' => $currency, 'unit_price' => $currency,
            ]],
            'consumer' => ['first_name' => $firstName, 'last_name' => $lastName,
                'phone_number' => $phone, 'email' => (string) $booking->contact_email],
            'country_code' => 'SA',
            'description' => $description,
            'merchant_url' => $this->merchantUrls('tamara', (string) $booking->reference_code, $state),
            'platform' => 'web',
            'is_mobile' => (bool) preg_match('/Android|iPhone|iPad|Mobile/i', (string) $this->request->userAgent()),
            'locale' => $this->siteContextService->currentLanguage() === 'en' ? 'en_US' : 'ar_SA',
            'risk_assessment' => $riskAssessment,
            'expires_in_minutes' => max(5, min(1440, (int) ($cfg['checkout_expiry_minutes'] ?? 30))),
        ];
        $paymentType = strtoupper(trim((string) ($cfg['payment_type'] ?? '')));
        if ($paymentType !== '') {
            if (! in_array($paymentType, ['PAY_BY_INSTALMENTS', 'PAY_NOW'], true)) {
                throw new \RuntimeException('TAMARA_PAYMENT_TYPE must be PAY_BY_INSTALMENTS or PAY_NOW.');
            }
            $payload['payment_type'] = $paymentType;
            if ($paymentType === 'PAY_BY_INSTALMENTS' && (int) ($cfg['instalments'] ?? 0) > 0) {
                $payload['instalments'] = (int) $cfg['instalments'];
            }
        }

        $response = Http::withToken((string) $cfg['api_token'])->acceptJson()->asJson()->timeout(25)
            ->post(rtrim((string) $cfg['base_url'], '/').'/checkout', $payload);
        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw new \RuntimeException('Tamara session request returned HTTP '.$response->status().'.');
        }
        $orderId = (string) ($json['order_id'] ?? '');
        $checkout = (string) ($json['checkout_url'] ?? '');
        if (! $this->validUuid($orderId) || $checkout === '') {
            throw new \RuntimeException('Tamara response is missing checkout details.');
        }
        return ['provider_reference' => $orderId, 'session_id' => (string) ($json['checkout_id'] ?? $orderId),
            'checkout_url' => $checkout, 'expires_minutes' => max(5, min(1440,
                (int) ($cfg['checkout_expiry_minutes'] ?? 30)))];
    }

    private function hotelRoomsFromSnapshot(array $snapshot): array
    {
        $rooms = $snapshot['hotel_rooms'] ?? [];
        if (is_array($rooms) && $rooms !== []) {
            return array_values(array_filter($rooms, 'is_array'));
        }

        return is_array($snapshot['hotel'] ?? null) ? [$snapshot['hotel']] : [];
    }

    private function tabbyItemDescription(object $booking, bool $isHotel, array $hotelRooms,
        bool $refundable): string
    {
        if ($isHotel) {
            $firstRoom = $hotelRooms[0] ?? [];
            $roomNames = array_values(array_unique(array_filter(array_map(
                static fn (array $room): string => trim((string) ($room['room_name'] ?? '')),
                $hotelRooms
            ))));
            $roomCount = array_sum(array_map(
                static fn (array $room): int => max(0, (int) ($room['stay']['rooms'] ?? 0)),
                $hotelRooms
            ));
            $city = trim((string) ($firstRoom['city'] ?? $booking->city_to ?? $booking->city_to_en ?? ''));
            $details = [
                'Hotel reservation',
                'hotel: '.trim((string) ($firstRoom['title'] ?? $booking->title ?? 'Wijha hotel booking')),
                $city !== '' ? 'city: '.$city : null,
                ! empty($booking->travel_date) ? 'check-in: '.$booking->travel_date : null,
                ! empty($booking->end_date) ? 'check-out: '.$booking->end_date : null,
                $roomCount > 0 ? 'rooms: '.$roomCount : null,
                $roomNames !== [] ? 'room: '.implode(', ', $roomNames) : null,
                'refundable: '.($refundable ? 'yes' : 'no'),
            ];

            return implode(' | ', array_filter($details));
        }

        $legs = $this->flightLegs($booking);
        $routes = [];
        foreach ($legs as $leg) {
            if (! is_array($leg)) {
                continue;
            }
            $from = trim((string) ($leg['from'] ?? ''));
            $to = trim((string) ($leg['to'] ?? ''));
            $date = trim((string) ($leg['departure'] ?? $leg['date'] ?? ''));
            if ($date !== '') {
                try {
                    $date = (new \DateTimeImmutable($date))->format('Y-m-d');
                } catch (\Throwable) {
                    // Keep the provider's stored date string when it is not parseable.
                }
            }
            $routes[] = trim($from.' to '.$to.($date !== '' ? ' on '.$date : ''));
        }
        $firstLeg = is_array($legs[0] ?? null) ? $legs[0] : [];
        $airline = trim((string) (($firstLeg['airline'] ?? $firstLeg['airline_name'] ?? '') ?: ''));
        $details = ['Flight reservation'];
        if ($routes !== []) {
            $details[] = implode('; ', $routes);
        }
        if ($airline !== '') {
            $details[] = 'airline: '.$airline;
        }
        $details[] = 'refundable: '.($refundable ? 'yes' : 'no');

        return implode(' | ', $details);
    }

    private function tabbyFlightReservationDetails(object $booking, array $snapshot): array
    {
        $itinerary = [];
        foreach ($this->flightLegs($booking) as $leg) {
            if (! is_array($leg)) {
                continue;
            }
            $entry = [
                'departure_city' => (string) ($leg['from'] ?? ''),
                'arrival_city' => (string) ($leg['to'] ?? ''),
                'carrier' => (string) ($leg['airline'] ?? $leg['airline_name'] ?? 'Airline'),
                'class' => ucfirst((string) ($snapshot['travelers']['cabin'] ?? 'economy')),
                'refundable' => $this->fareIsRefundable($leg['fare'] ?? []),
            ];
            $date = (string) ($leg['departure'] ?? $leg['date'] ?? '');
            if ($date !== '') {
                try {
                    $entry['departure_date'] = (new \DateTimeImmutable($date))->format(DATE_ATOM);
                } catch (\Throwable) {
                    $entry['departure_date'] = $date;
                }
            }
            $itinerary[] = $entry;
        }

        $passengers = $this->connection->table('passengers')->where('booking_id', $booking->id)
            ->orderBy('id')->get(['full_name']);
        $passengerDetails = [];
        foreach ($passengers as $passenger) {
            $fullName = trim((string) $passenger->full_name);
            if ($fullName === '') {
                continue;
            }
            $nameParts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $passengerDetails[] = [
                'full_name' => $fullName,
                'first_name' => (string) ($nameParts[0] ?? ''),
                'last_name' => implode(' ', array_slice($nameParts, 1)),
            ];
        }

        return [
            'itinerary' => $itinerary,
            'passengers' => $passengerDetails,
            'affiliate_name' => 'Wijha',
        ];
    }

    private function hotelIsRefundable(array $hotelRooms): bool
    {
        if ($hotelRooms === []) {
            return false;
        }
        foreach ($hotelRooms as $room) {
            if (empty($room['refundable'])) {
                return false;
            }
        }

        return true;
    }

    private function hotelOrderTitle(array $hotelRooms, string $fallback): string
    {
        $hotelName = trim((string) ($hotelRooms[0]['title'] ?? $fallback));
        $roomNames = array_values(array_unique(array_filter(array_map(
            static fn (array $room): string => trim((string) ($room['room_name'] ?? '')),
            $hotelRooms
        ))));

        return $hotelName.($roomNames !== [] ? ' - '.implode(', ', $roomNames) : '');
    }

    /** @return array{0:string,1:string} IATA city code and ISO country code */
    private function tamaraHotelLocation(object $booking, array $property, string $hotelCity): array
    {
        $countryValue = trim((string) ($property['country'] ?? ''));
        if ($countryValue === '') {
            $countryValue = trim((string) ($property['country_en'] ?? ''));
        }
        $country = $this->tamaraCountryCode($countryValue);
        $cityValues = [
            $property['city_id'] ?? '',
            $hotelCity,
            $booking->city_to ?? '',
            $booking->city_to_en ?? '',
        ];
        $cityValues = array_values(array_filter(array_map(static fn ($value): string => trim((string) $value),
            $cityValues)));
        $directCode = '';
        foreach ($cityValues as $value) {
            if (preg_match('/^[A-Za-z]{3}$/D', $value)) {
                $directCode = strtoupper($value);
                break;
            }
        }

        $airportData = json_decode((string) @file_get_contents(public_path('assets/airports.json')), true);
        $airportData = is_array($airportData) ? $airportData : [];
        $cityKeys = [];
        foreach ($cityValues as $value) {
            foreach ($this->placeNameAliases($value) as $alias) {
                $cityKeys[$alias] = true;
            }
        }
        $matches = [];
        $matchedCodeCountry = '';
        foreach ($airportData as $airport) {
            if (! is_array($airport)) {
                continue;
            }
            $code = strtoupper((string) ($airport['code'] ?? ''));
            $airportCountry = strtoupper((string) ($airport['country'] ?? ''));
            if ($directCode !== '' && $code === $directCode) {
                $matchedCodeCountry = $airportCountry;
            }
            if ($directCode === '' && $cityKeys !== []
                && $country !== '' && $airportCountry !== $country) {
                continue;
            }
            $airportCityKeys = array_fill_keys(array_merge(
                $this->placeNameAliases((string) ($airport['city'] ?? '')),
                $this->placeNameAliases((string) ($airport['ar'] ?? ''))
            ), true);
            if (($directCode !== '' && $code === $directCode)
                || ($directCode === '' && array_intersect_key($cityKeys, $airportCityKeys) !== [])) {
                if (preg_match('/^[A-Z]{3}$/D', $code)) {
                    $matches[] = [
                        'code' => $code,
                        'country' => $airportCountry,
                        'scheduled' => ! empty($airport['scheduled']),
                        'name' => (string) ($airport['name'] ?? ''),
                    ];
                }
            }
        }

        usort($matches, static function (array $a, array $b): int {
            $priority = ['RUH' => 10, 'JED' => 10, 'DMM' => 10, 'MED' => 8, 'AHB' => 7, 'TIF' => 7];
            return ($priority[$b['code']] ?? 0) <=> ($priority[$a['code']] ?? 0)
                ?: ((int) $b['scheduled'] <=> (int) $a['scheduled'])
                ?: ((int) str_contains(strtolower($b['name']), 'international')
                    <=> (int) str_contains(strtolower($a['name']), 'international'));
        });
        $cityCode = $directCode !== '' ? $directCode : (string) ($matches[0]['code'] ?? '');
        if ($country === '') {
            $country = $matchedCodeCountry !== '' ? $matchedCodeCountry : (string) ($matches[0]['country'] ?? '');
        } elseif ($matchedCodeCountry !== '' && $matchedCodeCountry !== $country) {
            throw new \DomainException('Hotel city IATA code does not match the configured hotel country. Check the hotel settings.');
        }
        if (! preg_match('/^[A-Z]{3}$/D', $cityCode) || ! preg_match('/^[A-Z]{2}$/D', $country)) {
            throw new \DomainException('Tamara needs the hotel city IATA code and ISO country code. Check the hotel city and country in its settings.');
        }

        return [$cityCode, $country];
    }

    private function tamaraCountryCode(string $country): string
    {
        $country = trim($country);
        if (preg_match('/^[A-Za-z]{2}$/D', $country)) {
            return strtoupper($country);
        }
        $key = $this->normalizePlaceName($country);
        $codes = [
            'saudiarabia' => 'SA', 'kingdomofsaudiarabia' => 'SA', 'السعودية' => 'SA',
            'المملكةالعربيةالسعودية' => 'SA', 'unitedarabemirates' => 'AE', 'uae' => 'AE', 'الامارات' => 'AE',
            'الإمارات' => 'AE', 'الاماراتالعربيةالمتحدة' => 'AE', 'الإماراتالعربيةالمتحدة' => 'AE',
            'bahrain' => 'BH', 'البحرين' => 'BH',
            'kuwait' => 'KW', 'الكويت' => 'KW', 'oman' => 'OM', 'عمان' => 'OM',
            'qatar' => 'QA', 'قطر' => 'QA', 'egypt' => 'EG', 'مصر' => 'EG',
            'jordan' => 'JO', 'الاردن' => 'JO', 'turkey' => 'TR', 'تركيا' => 'TR',
            'unitedkingdom' => 'GB', 'uk' => 'GB', 'المملكةالمتحدة' => 'GB',
            'unitedstates' => 'US', 'usa' => 'US', 'الولاياتالمتحدة' => 'US',
        ];

        return $codes[$key] ?? '';
    }

    private function normalizePlaceName(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return preg_replace('/[\p{P}\p{Z}\s_]+/u', '', $value) ?: '';
    }

    /** @return list<string> */
    private function placeNameAliases(string $value): array
    {
        $normalized = $this->normalizePlaceName($value);
        $aliases = [$normalized];
        $aliases[] = preg_replace('/^(?:ad|al|el)/', '', $normalized) ?: $normalized;
        $aliases[] = preg_replace('/^ال/u', '', $normalized) ?: $normalized;

        return array_values(array_unique(array_filter($aliases)));
    }

    private function fetchTabbyPayment(string $paymentId): array
    {
        $cfg = config('installment_payments.tabby');
        $response = Http::withToken((string) $cfg['secret_key'])->acceptJson()->timeout(20)
            ->get(rtrim((string) $cfg['base_url'], '/').'/api/v2/payments/'.rawurlencode($paymentId));
        if (! $response->successful() || ! is_array($response->json())) {
            throw new \RuntimeException('Tabby payment status could not be retrieved.');
        }
        return $response->json();
    }

    private function fetchTamaraOrder(string $orderId): array
    {
        $cfg = config('installment_payments.tamara');
        $response = Http::withToken((string) $cfg['api_token'])->acceptJson()->timeout(20)
            ->get(rtrim((string) $cfg['base_url'], '/').'/orders/'.rawurlencode($orderId));
        if (! $response->successful() || ! is_array($response->json())) {
            throw new \RuntimeException('Tamara order status could not be retrieved.');
        }
        return $response->json();
    }

    private function authorizeTamaraIfNeeded(string $orderId, array $order): array
    {
        $status = strtolower(str_replace([' ', '-'], '_', (string) ($order['status'] ?? '')));
        if ($status !== 'approved') {
            return $order;
        }
        $cfg = config('installment_payments.tamara');
        $response = Http::withToken((string) $cfg['api_token'])->acceptJson()->asJson()->timeout(20)
            ->post(rtrim((string) $cfg['base_url'], '/').'/orders/'.rawurlencode($orderId).'/authorise');
        if (! $response->successful()) {
            // Auto-authorisation is supported by some Tamara merchant accounts; fetch once to confirm it.
            $latest = $this->fetchTamaraOrder($orderId);
            if (strtolower((string) ($latest['status'] ?? '')) === 'approved') {
                throw new \RuntimeException('Tamara authorisation is still pending.');
            }
            return $latest;
        }
        $latest = $this->fetchTamaraOrder($orderId);
        if (strtolower((string) ($latest['status'] ?? '')) === 'approved') {
            throw new \RuntimeException('Tamara has not confirmed authorisation yet.');
        }
        return $latest;
    }

    private function matchesProviderOrder(string $provider, array $remote, object $booking, object $paymentRow): bool
    {
        $expectedAmount = number_format((float) $booking->total, 2, '.', '');
        if ($provider === 'tabby') {
            $reference = (string) ($remote['order']['reference_id'] ?? $remote['meta']['order_id'] ?? '');
            return ($remote['id'] ?? '') === $paymentRow->provider_reference
                && $reference === (string) $booking->reference_code
                && number_format((float) ($remote['amount'] ?? 0), 2, '.', '') === $expectedAmount
                && strtoupper((string) ($remote['currency'] ?? '')) === 'SAR';
        }
        return (string) ($remote['order_id'] ?? $remote['id'] ?? '') === (string) $paymentRow->provider_reference
            && (string) ($remote['order_reference_id'] ?? $remote['order_number'] ?? '') === (string) $booking->reference_code
            && number_format((float) ($remote['total_amount']['amount'] ?? 0), 2, '.', '') === $expectedAmount
            && strtoupper((string) ($remote['total_amount']['currency'] ?? '')) === 'SAR';
    }

    private function applyVerifiedPayment(string $provider, array $remote, object $booking, object $paymentRow): void
    {
        $status = $provider === 'tabby'
            ? strtoupper((string) ($remote['status'] ?? ''))
            : strtolower(str_replace([' ', '-'], '_', (string) ($remote['status'] ?? '')));
        $successful = $provider === 'tabby'
            ? in_array($status, ['AUTHORIZED', 'CLOSED'], true)
            : in_array($status, ['authorised', 'authorized', 'fully_captured', 'partially_captured'], true);
        if (! $successful) {
            $failed = $provider === 'tabby' ? in_array($status, ['REJECTED', 'EXPIRED'], true)
                : in_array($status, ['declined', 'canceled', 'cancelled', 'expired', 'fully_refunded'], true);
            $this->connection->table('payments')->where('booking_id', $booking->id)->where('provider', $provider)->update([
                'status' => $failed ? 'failed' : 'pending', 'provider_status' => strtolower($status),
                'provider_checkout_url' => $failed ? null : $paymentRow->provider_checkout_url,
                'provider_checkout_expires_at' => $failed ? null : $paymentRow->provider_checkout_expires_at,
            ]);
            return;
        }

        $id = (int) $booking->id;
        $this->connection->beginTransaction();
        try {
            $locked = $this->connection->table('bookings')->selectRaw(
                '*, (hold_expires_at IS NOT NULL AND hold_expires_at<=NOW()) AS hold_expired'
            )->where('id', $id)->lockForUpdate()->first();
            if (! $locked) {
                $this->connection->commit();
                return;
            }
            if ($locked->status === 'paid') {
                $this->connection->commit();
                return;
            }
            if ($locked->status !== 'pending_payment' || (int) $locked->hold_expired === 1) {
                $this->connection->table('payments')->where('booking_id', $id)->update([
                    'provider_status' => 'late_authorized_action_required',
                    'provider_checkout_url' => null, 'provider_checkout_expires_at' => null,
                ]);
                if ($locked->status === 'pending_payment') {
                    $bookingData = (array) $locked;
                    $bookingData['status'] = 'cancelled';
                    $bookingData['cancel_reason'] = 'hold_expired';
                    $this->connection->table('bookings')->where('id', $id)->update([
                        'status' => 'cancelled', 'cancel_reason' => 'hold_expired',
                    ]);
                    $this->bookingLifecycleService->bookingCancelledExtras($bookingData);
                    $this->bookingLifecycleService->bookingEvent($id, 'late_installment_payment_review',
                        'وصل اعتماد التقسيط بعد انتهاء مهلة الحجز؛ يلزم إلغاء الطلب لدى مزود التقسيط ومراجعة الحالة.');
                }
                $this->connection->commit();
                logger()->critical('Late authorized installment payment requires provider cancellation.', [
                    'provider' => $provider, 'booking_reference' => $locked->reference_code,
                    'provider_reference' => $paymentRow->provider_reference,
                ]);
                $this->cancelLatePayment($provider, $remote, $booking, $paymentRow);
                return;
            }
            $this->connection->table('bookings')->where('id', $id)->update(['status' => 'paid']);
            $this->connection->table('payments')->where('booking_id', $id)->where('provider', $provider)->update([
                'status' => 'paid', 'provider_status' => strtolower($status), 'paid_at' => now(),
                'provider_checkout_url' => null, 'provider_checkout_expires_at' => null,
            ]);
            $this->bookingLifecycleService->bookingPaidExtras($id);
            $this->connection->commit();
            try {
                $this->bookingConfirmationDeliveryService->deliver($id);
            } catch (\Throwable $error) {
                logger()->error('Installment paid booking email could not be delivered immediately.', [
                    'booking_reference' => $locked->reference_code, 'message' => $error->getMessage(),
                ]);
            }
        } catch (\Throwable $error) {
            if ($this->connection->transactionLevel() > 0) {
                $this->connection->rollBack();
            }
            throw $error;
        }
    }

    private function cancelLatePayment(string $provider, array $remote, object $booking, object $paymentRow): void
    {
        try {
            if ($provider === 'tabby') {
                $status = strtoupper((string) ($remote['status'] ?? ''));
                $path = '/api/v2/payments/'.rawurlencode((string) $paymentRow->provider_reference)
                    .($status === 'CLOSED' ? '/refunds' : '/close');
                $request = Http::withToken((string) config('installment_payments.tabby.secret_key'))
                    ->acceptJson()->timeout(20);
                $response = $status === 'CLOSED'
                    ? $request->asJson()->post(rtrim((string) config('installment_payments.tabby.base_url'), '/').$path,
                        ['amount' => number_format((float) $booking->total, 2, '.', ''),
                            'reference_id' => 'late-'.$booking->reference_code,
                            'reason' => 'Booking hold expired before confirmation'])
                    : $request->post(rtrim((string) config('installment_payments.tabby.base_url'), '/').$path);
                if ($response->successful()) {
                    $this->connection->table('payments')->where('booking_id', $booking->id)->update([
                        'provider_status' => $status === 'CLOSED' ? 'late_payment_refunded' : 'late_payment_closed',
                        'status' => $status === 'CLOSED' ? 'refunded' : 'failed',
                    ]);
                    return;
                }
                throw new \RuntimeException('Tabby late-payment cancellation returned HTTP '.$response->status());
            }

            $status = strtolower(str_replace([' ', '-'], '_', (string) ($remote['status'] ?? '')));
            $base = rtrim((string) config('installment_payments.tamara.base_url'), '/');
            $token = (string) config('installment_payments.tamara.api_token');
            if (in_array($status, ['authorised', 'authorized', 'approved'], true)) {
                $response = Http::withToken($token)->acceptJson()->asJson()->timeout(20)
                    ->post($base.'/orders/'.rawurlencode((string) $paymentRow->provider_reference).'/cancel', [
                        'total_amount' => ['amount' => number_format((float) $booking->total, 2, '.', ''), 'currency' => 'SAR'],
                        'shipping_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                        'tax_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                        'discount_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                        'items' => [[
                            'reference_id' => (string) $booking->reference_code, 'type' => 'Digital',
                            'name' => mb_substr((string) ($booking->title ?? 'Wijha flight booking'), 0, 255),
                            'sku' => (string) $booking->reference_code, 'quantity' => 1,
                            'total_amount' => ['amount' => number_format((float) $booking->total, 2, '.', ''), 'currency' => 'SAR'],
                            'unit_price' => ['amount' => number_format((float) $booking->total, 2, '.', ''), 'currency' => 'SAR'],
                            'tax_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                            'discount_amount' => ['amount' => '0.00', 'currency' => 'SAR'],
                        ]],
                    ]);
                if ($response->successful()) {
                    $this->connection->table('payments')->where('booking_id', $booking->id)->update([
                        'provider_status' => 'late_payment_cancelled', 'status' => 'failed',
                    ]);
                    return;
                }
                throw new \RuntimeException('Tamara late-order cancellation returned HTTP '.$response->status());
            }
            if (in_array($status, ['fully_captured', 'partially_captured'], true)) {
                $response = Http::withToken($token)->acceptJson()->asJson()->timeout(20)
                    ->post($base.'/payments/simplified-refund/'.rawurlencode((string) $paymentRow->provider_reference), [
                        'total_amount' => ['amount' => number_format((float) $booking->total, 2, '.', ''), 'currency' => 'SAR'],
                        'comment' => 'Booking hold expired before confirmation',
                        'merchant_refund_id' => 'late-'.$booking->reference_code,
                    ]);
                if ($response->successful()) {
                    $this->connection->table('payments')->where('booking_id', $booking->id)->update([
                        'provider_status' => 'late_payment_refunded', 'status' => 'refunded',
                    ]);
                    return;
                }
                throw new \RuntimeException('Tamara late-order refund returned HTTP '.$response->status());
            }
            throw new \RuntimeException('Tamara order is not in a cancellable or refundable state.');
        } catch (\Throwable $error) {
            logger()->critical('Late installment payment requires manual provider action.', [
                'provider' => $provider, 'booking_reference' => $booking->reference_code,
                'provider_reference' => $paymentRow->provider_reference, 'message' => $error->getMessage(),
            ]);
        }
    }

    private function bookingByReference(string $reference): ?object
    {
        if ($reference === '') {
            return null;
        }
        return $this->connection->table('bookings as b')->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->join('users as u', 'u.id', '=', 'b.user_id')
            ->select('b.*', 'o.kind', 'o.title', 'o.city_to', 'o.city_to_en', 'u.created_at as user_created_at')
            ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, NOW(), b.hold_expires_at), 0), 0) AS hold_seconds_remaining')
            ->where('b.reference_code', $reference)->first();
    }

    private function flightIsUnavailable(object $booking): bool
    {
        $snapshot = json_decode((string) ($booking->flight_details ?? ''), true) ?: [];
        $legs = $snapshot['legs'] ?? [];
        if (! is_array($legs) || $legs === []) {
            $legs = [['offer_id' => $booking->offer_id, 'date' => $booking->travel_date]];
        }
        foreach ($legs as $leg) {
            $offer = $this->connection->table('offers')->where('id', (int) ($leg['offer_id'] ?? 0))
                ->where('kind', 'flight')->where('active', 1)->first();
            if (! $offer || ! $this->flightScheduleService->isAvailable((array) $offer, (string) ($leg['date'] ?? ''))) {
                return true;
            }
        }
        return false;
    }

    private function flightLegs(object $booking): array
    {
        $snapshot = json_decode((string) ($booking->flight_details ?? ''), true) ?: [];
        return is_array($snapshot['legs'] ?? null) ? $snapshot['legs'] : [];
    }

    private function tamaraRiskAssessment(object $booking): array
    {
        $history = $this->connection->table('bookings as b')->leftJoin('payments as p', 'p.booking_id', '=', 'b.id')
            ->where('b.user_id', $booking->user_id)->where('b.status', 'paid')
            ->whereNotNull('p.paid_at')->where('b.id', '<>', $booking->id)
            ->select('p.paid_at')->orderBy('p.paid_at')->get();
        $dates = $history->pluck('paid_at')->filter()->map(fn ($date) => date('d-m-Y', strtotime((string) $date)))->values();
        $ageHours = max(0, (time() - strtotime((string) ($booking->user_created_at ?? now()))) / 3600);
        $score = max(0, min(100, 20 + ($ageHours < 24 ? 20 : 0) - min(10, $history->count() * 2)));
        return [
            'is_premium_customer' => false,
            'account_creation_date' => date('d-m-Y', strtotime((string) ($booking->user_created_at ?? now()))),
            'total_order_count' => $history->count(),
            'date_first_paid' => $dates->first(),
            'date_last_paid' => $dates->last(),
            'risk_score' => $score,
            'order_count_last_24h' => $history->filter(fn ($row) => strtotime((string) $row->paid_at) >= time() - 86400)->count(),
        ];
    }

    private function tabbyOrderHistory(int $userId, int $bookingId): array
    {
        return $this->connection->table('bookings as b')->join('payments as p', 'p.booking_id', '=', 'b.id')
            ->where('b.user_id', $userId)->where('b.id', '<>', $bookingId)->whereIn('p.status', ['paid', 'paid_demo'])
            ->orderByDesc('p.paid_at')->limit(5)->get(['b.reference_code', 'b.total', 'p.paid_at', 'p.method', 'p.status'])
            ->map(static fn (object $row): array => [
                'purchased_at' => (string) ($row->paid_at ?? now()->utc()->toIso8601String()),
                'amount' => number_format((float) $row->total, 2, '.', ''),
                'payment_method' => in_array($row->method, ['visa', 'mada', 'mastercard'], true) ? 'card' : 'other',
                'status' => $row->status === 'paid' ? 'paid' : 'new',
            ])->all();
    }

    private function merchantUrls(string $provider, string $reference, string $state): array
    {
        $base = '/payment/installment-return/'.$provider;
        $url = fn (string $result): string => rtrim($this->request->getSchemeAndHttpHost(), '/')
            .$this->siteContextService->url($base, ['ref' => $reference, 'state' => $state, 'result' => $result]);
        $urls = ['success' => $url('success'), 'cancel' => $url('cancel'), 'failure' => $url('failure')];
        if ($provider === 'tamara') {
            $urls['notification'] = rtrim($this->request->getSchemeAndHttpHost(), '/')
                .$this->siteContextService->url('/webhooks/tamara');
        }
        return $urls;
    }

    private function callbackState(string $provider, string $reference): string
    {
        return hash_hmac('sha256', $provider.'|'.$reference, (string) config('app.key'));
    }

    private function validTamaraWebhookToken(string $token, string $secret): bool
    {
        if ($token === '' || $secret === '') {
            return false;
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }
        $header = json_decode($this->base64UrlDecode($parts[0]), true);
        $claims = json_decode($this->base64UrlDecode($parts[1]), true);
        if (! is_array($header) || ! is_array($claims) || ($header['alg'] ?? '') !== 'HS256'
            || (isset($claims['exp']) && (int) $claims['exp'] < time())) {
            return false;
        }
        $expected = $this->base64UrlEncode(hash_hmac('sha256', $parts[0].'.'.$parts[1], $secret, true));
        return hash_equals($expected, $parts[2]);
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4 - strlen($value) % 4) % 4), true) ?: '';
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function safeCheckoutUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || empty($parts['host'])) {
            return false;
        }
        $host = strtolower((string) $parts['host']);
        $provider = (string) $this->request->route('provider', '');
        $domains = $provider === 'tabby' ? ['tabby.ai', 'tabby.sa'] : ['tamara.co'];
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }
        return false;
    }

    private function validUuid(string $value): bool
    {
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[1-8][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i', $value);
    }

    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name), 2) ?: [];
        return [$parts[0] ?? 'Customer', $parts[1] ?? ($parts[0] ?? 'Customer')];
    }

    private function tabbyPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';
        if (str_starts_with($digits, '00966')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '966')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '05')) {
            $digits = '966'.substr($digits, 1);
        } elseif (str_starts_with($digits, '5') && strlen($digits) === 9) {
            $digits = '966'.$digits;
        }
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            throw new \DomainException('Customer phone number is not valid for Tabby.');
        }
        return '+'.$digits;
    }

    private function tamaraPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';
        if (str_starts_with($digits, '00966')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '966')) {
            $digits = substr($digits, 3);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) < 8 || strlen($digits) > 13) {
            throw new \DomainException('Customer phone number is not valid for Tamara.');
        }
        return $digits;
    }

    private function airportCode(mixed $airport): string
    {
        if (is_array($airport)) {
            return strtoupper((string) ($airport[0] ?? 'UNK'));
        }
        return strtoupper(trim((string) ($airport ?: 'UNK')));
    }

    private function isSaudiAirport(string $code): bool
    {
        return in_array($code, ['RUH', 'JED', 'DMM', 'MED', 'AHB', 'TIF'], true);
    }

    private function tamaraCabin(string $cabin): string
    {
        return match (strtolower($cabin)) {
            'business' => 'Business', 'premium', 'premium_economy' => 'Premium', default => 'Economy',
        };
    }

    private function tamaraDate(string $date): string
    {
        try {
            return (new \DateTimeImmutable($date))->format('d-m-Y');
        } catch (\Throwable) {
            return date('d-m-Y');
        }
    }

    private function fareIsRefundable(mixed $fare): bool
    {
        $policy = is_array($fare) ? (string) ($fare['cancel'] ?? $fare['cancel_en'] ?? '') : (string) $fare;
        if ($policy === '') {
            return false;
        }
        return ! (str_contains(mb_strtolower($policy), 'غير مسترد')
            || str_contains(mb_strtolower($policy), 'non-refundable')
            || str_contains(mb_strtolower($policy), 'non refundable'));
    }

    private function checkCsrf(): void
    {
        $token = (string) $this->request->input('csrf', '');
        abort_unless($token !== '' && hash_equals($this->siteContextService->csrf(), $token), 419);
    }

    private function failBack(string $reference, string $ar, string $en): Response
    {
        $this->siteContextService->flash($this->message($ar, $en), 'error');
        return redirect($this->siteContextService->url('/payment', ['ref' => $reference]));
    }

    private function message(string $ar, string $en): string
    {
        return $this->siteContextService->currentLanguage() === 'en' ? $en : $ar;
    }
}
