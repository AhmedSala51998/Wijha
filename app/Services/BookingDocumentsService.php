<?php

namespace App\Services;

use App\Repositories\PassengerRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class BookingDocumentsService
{
    public function __construct(
        private readonly Response $response,
        private readonly PassengerRepository $passengers,
        private readonly BookingServicesHtmlService $bookingServicesHtmlService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightPlansService $flightPlansService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelDiscountsService $travelDiscountsService,
        private readonly TravelSeatsService $travelSeatsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showConfirmation(): Response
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
                $this->siteContextService->currentLanguage() === 'en' ? 'Order not found' : 'الطلب غير موجود',
                $this->views->make('site.booking-documents.show-confirmation.shell', [
                    'language' => $this->siteContextService->currentLanguage(),
                ])
            );
        }

        $passengers = $this->passengers->forDocument((int) $b['id']);
        $pageData = [];
        $flight = $b['kind'] === 'flight';
        $confirmed = $this->bookingLifecycleService->bookingIsConfirmed($b);
        $paid = $confirmed;
        $invoiceUrl = $confirmed
            ? '/invoice/'.$this->customerTaxInvoiceService->ensureBookingSlug((int) $b['id'])
            : '';
        $status = $b['status'] === 'company_credit'
            ? ($this->siteContextService->currentLanguage() === 'en' ? 'Confirmed on customer credit' : 'مؤكد على حساب العميل') :
            ($paid ? 'مكتمل تجريبيًا' : ($b['status'] === 'cancelled' ? 'ملغي' : 'بانتظار الدفع التجريبي'));
        $method = ['visa' => 'Visa', 'tabby' => 'تابي', 'tamara' => 'تمارا'][$b['method'] ?? ''] ?? 'لم تُحدد';
        $pageData['shell'] = [
            'b' => $b ?? null,
            'paid' => $paid ?? null,
            'status' => $status ?? null,
            'flight' => $flight ?? null,
            'bookingServicesHtmlService' => $this->bookingServicesHtmlService,
            'travelSeatsService' => $this->travelSeatsService,
            'travelDiscountsService' => $this->travelDiscountsService,
            'flightPlansService' => $this->flightPlansService,
            'hotelsService' => $this->hotelsService,
        ];
        foreach ($passengers as $i => $person) {
            $pageData['person-rows1'][] = ['i' => $i ?? null, 'person' => $person ?? null];
        }
        $pageData['box'] = [
            'b' => $b ?? null,
            'status' => $status ?? null,
            'method' => $method ?? null,
            'siteContextService' => $this->siteContextService,
            'travelBookingService' => $this->travelBookingService,
            'paid' => $paid ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'invoiceUrl' => $invoiceUrl,
        ];

        return $this->portalLayoutService->page('تفاصيل الطلب', $this->views->make(
            'site.booking-documents.show-confirmation.page-markup',
            ['sections' => $pageData ?? []],
        ));
    }

    public function showTravelDocument(): Response
    {
        $reference = (string) ($this->request->query('ref') ?? '');
        $b = $reference !== ''
            ? $this->travelBookingService->ownedBookingByReference($reference)
            : $this->travelBookingService->ownedBooking(
                $this->siteContextService->queryId('bookings', 'id')
            );
        if (! $b || ! $this->bookingLifecycleService->bookingIsConfirmed($b)) {
            $this->response->setStatusCode(404);
            $language = $this->siteContextService->currentLanguage();

            return $this->portalLayoutService->page(
                $language === 'en' ? 'Not available' : 'غير متاح',
                $this->views->make('site.booking-documents.show-travel-document.shell', [
                    'language' => $language,
                ])
            );
        }

        $passengers = $this->passengers->forDocument((int) $b['id'], true);
        $this->response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $this->response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $this->response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $flight = $b['kind'] === 'flight';
        $responseData = [];
        $responseData['toolbar'] = [
            'siteContextService' => $this->siteContextService,
            'b' => $b ?? null,
            'flight' => $flight ?? null,
            'flightPlansService' => $this->flightPlansService,
            'travelSeatsService' => $this->travelSeatsService,
            'hotelsService' => $this->hotelsService,
        ];
        foreach ($passengers as $i => $person) {
            $responseData['person-rows1'][] = [
                'i' => $i ?? null,
                'person' => $person ?? null,
                'flight' => $flight ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['grid'] = [
            'b' => $b ?? null,
            'travelBookingService' => $this->travelBookingService,
        ];
        $this->response->setContent($this->views->make(
            'site.booking-documents.show-travel-document.panel',
            ['sections' => $responseData ?? []],
        )->render());

        return $this->response;
    }
}
