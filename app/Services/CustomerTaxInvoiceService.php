<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Response;
use App\Repositories\PassengerRepository;

#[Scoped]
final class CustomerTaxInvoiceService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly ConfigRepository $config,
        private readonly Factory $views,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly InvoiceQrSvgService $qr,
        private readonly PdfDocumentService $pdfDocumentService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly BookingSupplierResolverService $bookingSupplierResolverService,
        private readonly PassengerRepository $passengers,
        private readonly TravelBookingService $travelBookingService,
        private readonly Response $response,
    ) {}

    public function ensureBookingSlug(int $bookingId): string
    {
        $invoiceId = (int) ($this->connection->table('accounting_invoices')
            ->where('booking_id', $bookingId)->where('invoice_type', 'sales')->value('id') ?? 0);
        $row = $this->connection->table('public_invoice_links')->where('booking_id', $bookingId)->first();
        if ($row) {
            if ($invoiceId > 0 && empty($row->invoice_id)) {
                $this->connection->table('public_invoice_links')->where('id', $row->id)
                    ->whereNull('invoice_id')->update(['invoice_id' => $invoiceId]);
            }

            return (string) $row->public_slug;
        }
        if ($invoiceId > 0) {
            $row = $this->connection->table('public_invoice_links')->where('invoice_id', $invoiceId)->first();
            if ($row) {
                $this->connection->table('public_invoice_links')->where('id', $row->id)
                    ->update(['booking_id' => $bookingId]);

                return (string) $row->public_slug;
            }
        }
        $this->connection->table('public_invoice_links')->insertOrIgnore([
            'public_slug' => bin2hex(random_bytes(24)),
            'booking_id' => $bookingId,
            'invoice_id' => $invoiceId ?: null,
        ]);
        $row = $this->connection->table('public_invoice_links')->where('booking_id', $bookingId)->first();
        if (! $row) {
            throw new \RuntimeException('Could not create the public invoice link.');
        }

        return (string) $row->public_slug;
    }

    public function ensureInvoiceSlug(int $invoiceId, ?int $bookingId = null): string
    {
        if ($bookingId && $bookingId > 0) {
            return $this->ensureBookingSlug($bookingId);
        }
        $row = $this->connection->table('public_invoice_links')->where('invoice_id', $invoiceId)->first();
        if ($row) {
            return (string) $row->public_slug;
        }
        $this->connection->table('public_invoice_links')->insertOrIgnore([
            'public_slug' => bin2hex(random_bytes(24)),
            'invoice_id' => $invoiceId,
        ]);
        $row = $this->connection->table('public_invoice_links')->where('invoice_id', $invoiceId)->first();
        if (! $row) {
            throw new \RuntimeException('Could not create the public invoice link.');
        }

        return (string) $row->public_slug;
    }

    public function bookingEmailData(int $bookingId, string $language = 'ar'): array
    {
        $slug = $this->ensureBookingSlug($bookingId);
        $invoice = $this->bookingInvoice($bookingId);
        if (! $invoice) {
            throw new \RuntimeException('Paid booking not found for customer invoice email.');
        }

        $language = $language === 'en' ? 'en' : 'ar';
        $invoiceUrl = $this->absoluteUrl('/invoice/'.$slug);

        return [
            'invoice' => $invoice,
            'invoiceUrl' => $invoiceUrl,
            'bookingUrl' => $this->absoluteUrl('/confirmation?ref='.rawurlencode((string) $invoice['reference_code'])),
            'qrUrl' => $this->absoluteUrl('/invoice-qr/'.$slug),
            'qrSvgDataUri' => 'data:image/svg+xml;base64,'.base64_encode($this->qr->svg($invoiceUrl)),
            'language' => $language,
        ];
    }

    public function emailHtml(int $bookingId, string $language = 'ar', bool $attachmentsIncluded = true): string
    {
        return $this->views->make('site.customer-invoice.email', [
            ...$this->bookingEmailData($bookingId, $language),
            'attachmentsIncluded' => $attachmentsIncluded,
        ])->render();
    }

    /** Inline PNG keeps the QR visible in Gmail and other clients that reject SVG sources. */
    public function emailInlineImages(int $bookingId): array
    {
        $data = $this->bookingEmailData($bookingId);

        return [
            'wijha-invoice-qr' => [
                'name' => 'wijha-invoice-qr.png',
                'mime' => 'image/png',
                'data' => $this->qr->png($data['invoiceUrl']),
            ],
        ];
    }

    public function emailAttachments(int $bookingId, string $language = 'ar'): array
    {
        $data = $this->bookingEmailData($bookingId, $language);
        $booking = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->selectRaw('b.*,o.kind AS offer_kind,o.title AS offer_title,o.title_en,o.city_from,o.city_to,'
                .'o.flight_details AS offer_flight_details,'
                .'o.city_from_en,o.city_to_en')
            ->where('b.id', $bookingId)
            ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
            ->first();
        if (! $booking) {
            throw new \RuntimeException('A paid booking is required for email attachments.');
        }
        $data['booking'] = $booking;
        $bookingData = (array) $booking;
        $travelDocumentCss = file_get_contents(public_path('assets/travel-document.css'));
        $travelDocumentCss = is_string($travelDocumentCss)
            ? (preg_replace('~@import\\s+url\\([^;]+;~i', '', $travelDocumentCss) ?? $travelDocumentCss)
            : '';
        $sections = [
            'toolbar' => [
                'siteContextService' => $this->siteContextService,
                'b' => $bookingData,
                'flight' => ($booking->offer_kind ?? '') === 'flight',
                'flightPlansService' => app(FlightPlansService::class),
                'travelSeatsService' => app(TravelSeatsService::class),
                'hotelsService' => app(HotelsService::class),
            ],
            'grid' => [
                'b' => $bookingData,
                'travelBookingService' => $this->travelBookingService,
                'pdfAttachment' => true,
                'pdfLanguage' => $language,
            ],
        ];
        foreach ($this->passengers->forDocument($bookingId, true) as $i => $person) {
            $sections['person-rows1'][] = [
                'i' => $i,
                'person' => $person,
                'flight' => ($booking->offer_kind ?? '') === 'flight',
                'travelBookingService' => $this->travelBookingService,
                'pdfAttachment' => true,
                'pdfLanguage' => $language,
            ];
        }
        $bookingPdfData = [
            'sections' => $sections,
            'pdfAttachment' => true,
            'pdfLanguage' => $language,
            'travelDocumentCss' => $travelDocumentCss,
        ];
        $reference = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) $booking->reference_code));
        $originalLocale = app()->getLocale();
        try {
            app()->setLocale($language);
            $bookingPdf = $this->pdfDocumentService->fromView(
                'site.booking-documents.show-travel-document.panel',
                $bookingPdfData,
                $language,
            );
        } finally {
            app()->setLocale($originalLocale);
        }
        $invoicePdf = $this->pdfDocumentService->fromView(
            'site.customer-invoice.attachment-invoice',
            $data,
            $language,
        );

        $attachments = [
            [
                'name' => 'Wijha-Booking-'.$reference.'.pdf',
                'mime' => 'application/pdf',
                'data' => $bookingPdf,
            ],
            [
                'name' => 'Wijha-Tax-Invoice-'.$reference.'.pdf',
                'mime' => 'application/pdf',
                'data' => $invoicePdf,
            ],
        ];

        if (count($attachments) !== 2) {
            throw new \RuntimeException('Booking confirmation must contain exactly two PDF attachments.');
        }

        foreach ($attachments as $attachment) {
            if (! is_string($attachment['data']) || ! str_starts_with($attachment['data'], '%PDF-')) {
                throw new \RuntimeException('Generated booking confirmation PDF is empty or invalid: '.$attachment['name']);
            }
        }

        return $attachments;
    }

    public function show(string $slug): Response
    {
        $invoice = $this->invoiceForSlug($slug);
        if (! $invoice) {
            $this->response->setStatusCode(404);

            return $this->portalLayoutService->page(
                'الفاتورة غير موجودة',
                $this->views->make('site.customer-invoice.not-found')
            );
        }
        $this->response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $this->response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $this->portalLayoutService->page(
            'التحقق من الفاتورة',
            $this->views->make('site.customer-invoice.page', [
                'invoice' => $invoice,
                'qrUrl' => '/invoice-qr/'.$slug,
                'language' => $this->siteContextService->currentLanguage(),
            ])
        );
    }

    public function qr(string $slug): Response
    {
        if (! $this->connection->table('public_invoice_links')->where('public_slug', $slug)->exists()) {
            return $this->response->setStatusCode(404)->setContent('');
        }
        $this->response->headers->set('Content-Type', 'image/svg+xml; charset=UTF-8');
        $this->response->headers->set('Cache-Control', 'private, max-age=3600');
        $this->response->headers->set('X-Content-Type-Options', 'nosniff');

        return $this->response->setContent($this->qr->svg($this->absoluteUrl('/invoice/'.$slug)));
    }

    private function invoiceForSlug(string $slug): ?array
    {
        if (! preg_match('/^[a-f0-9]{48}$/D', $slug)) {
            return null;
        }
        $link = $this->connection->table('public_invoice_links')->where('public_slug', $slug)->first();
        if (! $link) {
            return null;
        }

        return ! empty($link->booking_id)
            ? $this->bookingInvoice((int) $link->booking_id)
            : $this->accountingInvoice((int) $link->invoice_id);
    }

    private function bookingInvoice(int $bookingId): ?array
    {
        $booking = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->selectRaw('b.*,o.title AS offer_title,o.title_en AS offer_title_en,o.kind AS offer_kind,'
                .'o.flight_details AS offer_flight_details,'
                .'o.city_from,o.city_to,o.city_from_en,o.city_to_en')
            ->where('b.id', $bookingId)
            ->first();
        if (! $booking) {
            return null;
        }
        $booking = (array) $booking;
        if (! in_array($booking['status'], ['paid', 'paid_demo', 'company_credit'], true)) {
            return null;
        }
        $accountingInvoice = $this->connection->table('accounting_invoices')
            ->where('booking_id', $bookingId)->where('invoice_type', 'sales')->first();
        $settings = (array) ($this->connection->table('accounting_settings')->where('id', 1)->first() ?? []);
        $paidAt = $this->connection->table('payments')
            ->where('booking_id', $bookingId)->whereIn('status', ['paid', 'paid_demo'])->orderByDesc('paid_at')->value('paid_at');
        $issueDate = (string) ($accountingInvoice->issue_date ?? substr((string) ($paidAt ?: $booking['created_at']), 0, 10));
        $gross = round((float) ($accountingInvoice->grand_total ?? $booking['total']), 2);
        $settled = 0.0;
        $settlementCount = 0;
        if ($accountingInvoice) {
            $settlementQuery = $this->connection->table('accounting_invoice_settlements')
                ->where('invoice_id', $accountingInvoice->id)
                ->selectRaw("COUNT(*) AS settlement_count, COALESCE(SUM(CASE WHEN settlement_kind IN ('receipt','supplier_refund') THEN amount ELSE -amount END),0) AS settled")
                ->first();
            $settlementCount = (int) ($settlementQuery->settlement_count ?? 0);
            $settled = (float) ($settlementQuery->settled ?? 0);
        } elseif (in_array($booking['status'], ['paid', 'paid_demo'], true)) {
            $settled = $gross;
        }
        if (in_array($booking['status'], ['paid', 'paid_demo'], true) && $settlementCount === 0) {
            $settled = $gross;
        }
        $settled = min($gross, max(0, round($settled, 2)));
        $remaining = max(0, round($gross - $settled, 2));
        $rate = (float) ($settings['standard_vat_rate'] ?? 15);
        $vat = $accountingInvoice
            ? round((float) $accountingInvoice->vat_total, 2)
            : ($rate > 0 ? round($gross * $rate / (100 + $rate), 2) : 0.0);
        $vat = min($gross, max(0, $vat));
        $isHotel = ($booking['offer_kind'] ?? '') === 'hotel';
        $supplierName = trim((string) ($accountingInvoice->supplier_name ?? ''));
        if ($supplierName === '') {
            $supplierName = $this->bookingSupplierResolverService->resolve($booking);
        }

        return [
            'invoice_number' => (string) ($accountingInvoice->invoice_number ?? (
                'WJC-'.date('Y', strtotime($issueDate)).'-'.$booking['reference_code']
            )),
            'issue_date' => $issueDate,
            'customer_name' => (string) $booking['contact_name'],
            'reference_code' => (string) $booking['reference_code'],
            'kind_label' => $isHotel ? 'إقامة فندقية' : 'رحلة طيران',
            'service_title' => (string) $booking['offer_title'],
            'service_title_en' => (string) ($booking['offer_title_en'] ?? $booking['offer_title']),
            'supplier_name' => $supplierName,
            'route_or_location' => $isHotel
                ? (string) ($booking['city_to'] ?? '')
                : trim((string) ($booking['city_from'] ?? '').' ← '.(string) ($booking['city_to'] ?? '')),
            'route_or_location_en' => $isHotel
                ? (string) ($booking['city_to_en'] ?? $booking['city_to'] ?? '')
                : trim((string) ($booking['city_from_en'] ?? $booking['city_from'] ?? '').' → '
                    .(string) ($booking['city_to_en'] ?? $booking['city_to'] ?? '')),
            'travel_date' => (string) $booking['travel_date'],
            'end_date' => (string) ($booking['end_date'] ?? ''),
            'guests' => (int) $booking['guests'],
            'net_total' => round((float) ($accountingInvoice->net_total ?? ($gross - $vat)), 2),
            'vat_rate' => (float) ($accountingInvoice->standard_vat_rate ?? $rate),
            'vat_total' => $vat,
            'grand_total' => $gross,
            'status' => $remaining <= 0.01 ? 'مدفوعة بالكامل' : ($settled > 0 ? 'مدفوعة جزئيًا' : 'مستحقة'),
            'status_en' => $remaining <= 0.01 ? 'Paid in full' : ($settled > 0 ? 'Partially paid' : 'Due'),
            'is_paid' => $remaining <= 0.01,
            'paid_total' => $settled,
            'remaining_total' => $remaining,
            'seller_name' => (string) ($accountingInvoice->seller_name ?? $settings['seller_name'] ?? 'وجهة'),
            'seller_vat_number' => (string) ($accountingInvoice->seller_vat_number
                ?? $settings['seller_vat_number'] ?? ''),
            'seller_cr_number' => (string) ($accountingInvoice->seller_cr_number
                ?? $settings['commercial_registration'] ?? ''),
            'seller_address' => (string) ($accountingInvoice->seller_address
                ?? $settings['seller_address'] ?? ''),
            'seller_city' => (string) ($accountingInvoice->seller_city ?? $settings['seller_city'] ?? ''),
            'unit_gross' => round($gross / max(1, (int) $booking['guests']), 2),
            'passengers' => $this->connection->table('passengers')->where('booking_id', $bookingId)
                ->orderBy('id')->pluck('full_name')->all(),
            'service_kind' => (string) ($booking['offer_kind'] ?? 'flight'),
            'flight_legs' => ($booking['offer_kind'] ?? '') === 'flight'
                ? $this->flightLegSummaries(
                    (string) ($booking['flight_details'] ?? ''),
                    (string) ($booking['offer_flight_details'] ?? ''),
                    (int) ($booking['offer_id'] ?? 0)
                ) : [],
            'currency' => 'ر.س',
        ];
    }

    private function flightLegSummaries(
        string $flightDetails,
        string $offerFlightDetails = '',
        int $bookingOfferId = 0,
    ): array
    {
        $data = json_decode($flightDetails, true);
        $offer = json_decode($offerFlightDetails, true);
        $offer = is_array($offer) ? $offer : [];
        if (! is_array($data) || ! is_array($data['legs'] ?? null)) {
            return [];
        }

        $result = [];
        foreach ($data['legs'] as $leg) {
            if (! is_array($leg)) {
                continue;
            }
            $legOffer = (int) ($leg['offer_id'] ?? 0) === $bookingOfferId ? $offer : [];
            $from = strtoupper((string) ($leg['from'] ?? ''));
            $to = strtoupper((string) ($leg['to'] ?? ''));
            try {
                $departure = new \DateTimeImmutable((string) ($leg['departure'] ?? ''));
                $arrival = new \DateTimeImmutable((string) ($leg['arrival'] ?? ''));
            } catch (\Throwable) {
                $departure = null;
                $arrival = null;
            }
            $result[] = [
                'airline' => (string) ($leg['airline'] ?? ''),
                'flight_number' => (string) ($leg['flight_number'] ?? ''),
                'from_code' => $from,
                'from_airport' => $this->flightConnectionsService->flightAirportByCode($from)[1] ?? $from,
                'from_terminal_name' => (string) (($leg['from_terminal_name'] ?? '') ?: ($legOffer['from_terminal_name'] ?? '')),
                'from_terminal_number' => (string) (($leg['from_terminal_number'] ?? '') ?: ($legOffer['from_terminal_number'] ?? '')),
                'departure_date' => $departure?->format('Y-m-d') ?? '',
                'departure_time' => $departure?->format('H:i') ?? '',
                'to_code' => $to,
                'to_airport' => $this->flightConnectionsService->flightAirportByCode($to)[1] ?? $to,
                'to_terminal_name' => (string) (($leg['to_terminal_name'] ?? '') ?: ($legOffer['to_terminal_name'] ?? '')),
                'to_terminal_number' => (string) (($leg['to_terminal_number'] ?? '') ?: ($legOffer['to_terminal_number'] ?? '')),
                'arrival_date' => $arrival?->format('Y-m-d') ?? '',
                'arrival_time' => $arrival?->format('H:i') ?? '',
            ];
        }

        return $result;
    }

    private function accountingInvoice(int $invoiceId): ?array
    {
        $row = $this->connection->table('accounting_invoices')->where('id', $invoiceId)->first();
        if (! $row) {
            return null;
        }
        $row = (array) $row;
        $bookingInvoice = ! empty($row['booking_id']) ? $this->bookingInvoice((int) $row['booking_id']) : null;
        if ($bookingInvoice) {
            $bookingInvoice['invoice_number'] = (string) $row['invoice_number'];
            $bookingInvoice['issue_date'] = (string) $row['issue_date'];
            $bookingInvoice['seller_name'] = (string) $row['seller_name'];
            $bookingInvoice['seller_vat_number'] = (string) $row['seller_vat_number'];

            return $bookingInvoice;
        }

        return [
            'invoice_number' => (string) $row['invoice_number'],
            'issue_date' => (string) $row['issue_date'],
            'customer_name' => (string) $row['counterparty_name'],
            'reference_code' => (string) ($row['counterparty_reference'] ?? ''),
            'kind_label' => 'فاتورة ضريبية',
            'service_title' => 'فاتورة ضريبية',
            'service_title_en' => 'Tax invoice',
            'route_or_location' => '',
            'route_or_location_en' => '',
            'travel_date' => '',
            'end_date' => '',
            'guests' => 0,
            'net_total' => (float) $row['net_total'],
            'vat_rate' => (float) $row['standard_vat_rate'],
            'vat_total' => (float) $row['vat_total'],
            'grand_total' => (float) $row['grand_total'],
            'status' => 'فاتورة صادرة',
            'is_paid' => false,
            'seller_name' => (string) $row['seller_name'],
            'seller_vat_number' => (string) $row['seller_vat_number'],
            'seller_cr_number' => (string) ($row['seller_cr_number'] ?? ''),
            'seller_address' => (string) ($row['seller_address'] ?? ''),
            'seller_city' => (string) ($row['seller_city'] ?? ''),
            'unit_gross' => (float) $row['grand_total'],
            'passengers' => [],
            'service_kind' => '',
            'supplier_name' => trim((string) ($row['supplier_name'] ?? '')),
            'flight_legs' => [],
            'currency' => 'ر.س',
        ];
    }

    private function absoluteUrl(string $path): string
    {
        return rtrim((string) $this->config->get('app.url', 'http://localhost'), '/').'/'.ltrim($path, '/');
    }
}
