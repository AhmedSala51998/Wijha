<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class SitePagesService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightsService $flightsService,
        private readonly HomeFaqService $homeFaqService,
        private readonly HomeSlidesService $homeSlidesService,
        private readonly HotelsPagesService $hotelsPagesService,
        private readonly HotelsReadyService $hotelsReadyService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showGuide(): Response
    {
        $pageData = [];
        $pageData['shell'] = true;
        foreach ([
            [
                '01',
                'ابحث بالطريقة المناسبة',
                ('اختر ذهابًا فقط أو ذهابًا وعودة أو وجهات متعددة. ابحث عن '
                    .'المدينة أو رمز ')
                    .'المطار، وحدد التاريخ والمسافرين ودرجة السفر.',
            ],
            [
                '02',
                'قارن قبل الاختيار',
                ('استخدم فلاتر التوقفات وشركة الطيران والأوقات والأمتعة، وقارن '
                    .'الأيام في ')
                    .'التقويم. السعر النهائي يعتمد على اليوم والفئة والمسافرين.',
            ],
            [
                '03',
                'اعرف أمتعتك',
                ('حقيبة المقصورة معك داخل الطائرة، والأمتعة المسجّلة تُسلّم عند '
                    .'المطار. الوزن ')
                    .'موضح لكل فئة ولكل رحلة؛ صفر كجم يعني أن أمتعة هذا النوع غير مشمولة.',
            ],
            [
                '04',
                'راجع التوقفات',
                ('الرحلة المباشرة لا تحتوي على توقف. راجع مطار الانتظار ومدته '
                    .'في الرحلات ')
                    .'المتصلة، وتحقق من متطلبات العبور لدى الجهات الرسمية قبل السفر الفعلي.',
            ],
            [
                '05',
                'جهّز بيانات المسافرين',
                ('اكتب الاسم كما في الجواز، وراجع الجنسية وتاريخ الميلاد '
                    .'وانتهاء الجواز. فحص ')
                    .'الصيغة داخل الموقع لا يؤكد صلاحية الجواز أو متطلبات الدخول.',
            ],
            [
                '06',
                'تابع طلبك',
                ('تجد ملخص المسافرين والأمتعة والتوقفات في طلباتي. يمكنك إلغاء '
                    .'الطلب الذي لم ')
                    .'يكتمل دفعه، أو حفظ مستند الطلب المكتمل من زر طباعة / حفظ PDF.',
            ],
        ] as [$number, $title, $body]) {
            $pageData['item-rows1'][] = [
                'number' => $number ?? null,
                'title' => $title ?? null,
                'body' => $body ?? null,
            ];
        }
        $pageData['box'] = true;
        foreach ([
            'مراجعة الاسم وتواريخ الجواز',
            'التحقق من متطلبات الدخول والعبور لدى الجهات الرسمية',
            'مراجعة وزن الأمتعة لكل رحلة',
            'مراجعة مطارات المغادرة والوصول وأوقات التوقف',
            'حفظ مرجع الطلب والمستند',
        ] as $label) {
            $pageData['label-rows2'][] = ['label' => $label ?? null];
        }
        $pageData['note'] = ['bookingLifecycleService' => $this->bookingLifecycleService];

        return $this->portalLayoutService->page('دليل السفر والمساعدة', $this->views->make(
            'site.site-pages.show-guide.page-markup',
            ['sections' => $pageData ?? []],
        ));
    }

    public function showHome(): Response
    {
        $offers = $this->connection->table('offers')
            ->where('active', 1)
            ->where('kind', 'flight')
            ->orderByRaw('id')
            ->limit(8)
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $featuredHotels = $this->connection->table('offers')
            ->where('active', 1)
            ->where('kind', 'hotel')
            ->orderByRaw('id DESC')
            ->limit(6)
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $pageData = [];
        $heroEn = $this->siteContextService->currentLanguage() === 'en';
        $slides = $heroEn ? [
            [
                'Explore the world your way',
                'Every journey starts',
                'with a destination.',
                'Find a flight or stay that fits your plans.',
                'https://images.unsplash.com/photo-1500534623283-312aade485b7?w=1800&q=85',
            ],
            [
                'Flights made simpler',
                'Your next journey',
                'is within reach.',
                'Browse destinations and plan your trip with ease.',
                'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1800&q=85',
            ],
            [
                'Stay somewhere special',
                'Find a place',
                'to call yours.',
                'Explore stays that match the way you travel.',
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1800&q=85',
            ],
        ] : [
            [
                'اكتشف العالم على طريقتك',
                'كل رحلة تبدأ',
                'بوجهة.',
                'ابحث عن رحلة أو إقامة تناسب خطتك.',
                'https://images.unsplash.com/photo-1500534623283-312aade485b7?w=1800&q=85',
            ],
            [
                'سافر بخطوات أسهل',
                'رحلتك القادمة',
                'أقرب مما تتخيل.',
                'استكشف وجهات جديدة وخطط لرحلتك بكل سهولة.',
                'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1800&q=85',
            ],
            [
                'إقامة تناسبك',
                'مكان مميز',
                'لكل رحلة.',
                'اختر الإقامة المناسبة لوجهتك ووقتك.',
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1800&q=85',
            ],
        ];
        $slides = $this->homeSlidesService->homeSlides($slides, $heroEn);
        $heroImages = [
            '/hero-image?image=hero-alula.jpg',
            '/hero-image?image=hero-amalfi.jpg',
            '/hero-image?image=hero-kyoto.jpg',
        ];
        foreach ($slides as $i => &$slide) {
            if ($i < 3 && isset($slide[4])) {
                $slide[4] = $heroImages[$i];
            }
        }
        unset($slide);
        $homeContent = $this->siteSettingsService->siteContent();
        $suffix = $heroEn ? 'en' : 'ar';
        foreach (['eyebrow', 'title', 'accent', 'description'] as $pos => $key) {
            $value = $homeContent['home_'.$key.'_'.$suffix] ?? '';
            if ($value !== '' && empty($homeContent['home_slides_'.$suffix])) {
                $slides[0][$pos] = $value;
            }
        }
        $pageData['hero'] = ['heroEn' => $heroEn ?? null];
        foreach ($slides as $i => $slide) {
            $pageData['slide-rows1'][] = [
                'siteContextService' => $this->siteContextService,
                'i' => $i ?? null,
                'slide' => $slide ?? null,
                'heroEn' => $heroEn ?? null,
            ];
        }
        $pageData['shell'] = ['heroEn' => $heroEn ?? null];
        foreach ($slides as $i => $slide) {
            $pageData['slide-rows2'][] = ['i' => $i ?? null, 'heroEn' => $heroEn ?? null];
        }
        $pageData['hero-arrows'] = ['slides' => $slides ?? null, 'heroEn' => $heroEn ?? null];
        $flightControlInput = [];
        $controlInput = $flightControlInput ?? $this->request->query();
        $travelers = $this->flightPlansService->flightTravelers($controlInput);
        $trip = in_array($controlInput['trip'] ?? '', ['return', 'multi'], true) ? $controlInput['trip'] :
            'oneway';
        $pageData['flight-controls'] = [
            'trip' => $trip ?? null,
            'controlInput' => $controlInput ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'flightsService' => $this->flightsService,
        ];
        foreach ([
            'adults' => ['البالغون', '12 سنة فأكثر', 1],
            'children' => ['الأطفال', 'من سنتين إلى 11 سنة', 0],
            'infants' => ['الرضّع', 'أقل من سنتين', 0],
        ] as $key => $v) {
            $pageData['v-rows3'][] = [
                'v' => $v ?? null,
                'key' => $key ?? null,
                'travelers' => $travelers ?? null,
            ];
        }
        $pageData['traveler-limit'] = true;
        foreach ($this->flightPlansService->flightCabins() as $key => $c) {
            $pageData['c-rows4'][] = [
                'key' => $key ?? null,
                'travelers' => $travelers ?? null,
                'c' => $c ?? null,
            ];
        }
        $pageData['fare-select'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'trip' => $trip ?? null,
        ];
        foreach ((array) ($controlInput['leg_from'] ?? []) as $n => $city) {
            $pageData['city-rows5'][] = [
                'city' => $city ?? null,
                'controlInput' => $controlInput ?? null,
                'n' => $n ?? null,
            ];
        }
        $pageData['flight-link'] = ['trip' => $trip ?? null];
        $pageData['search-fields'] = ['hotelsService' => $this->hotelsService];
        $en = $this->siteContextService->currentLanguage() === 'en';
        $pageData['shell-2'] = [
            'en' => $en ?? null,
            'siteContextService' => $this->siteContextService,
        ];
        foreach ($offers as $o) {
            $f = $this->flightInfoService->flightInfo($o, date('Y-m-d'));
            $fares = $this->flightsService->flightFares($o, date('Y-m-d'));
            $pageData['o-rows6'][] = [
                'o' => $o ?? null,
                'f' => $f ?? null,
                'en' => $en ?? null,
                'flightConnectionsService' => $this->flightConnectionsService,
                'flightsService' => $this->flightsService,
                'travelBookingService' => $this->travelBookingService,
                'flightPlansService' => $this->flightPlansService,
                'siteContextService' => $this->siteContextService,
            ];
        }
        $pageData['home-routes-empty'] = ['siteContextService' => $this->siteContextService];
        $en = $this->siteContextService->currentLanguage() === 'en';
        $destinations = [
            ['دبي', 'Dubai', 'photo-1512453979798-5ea266f8880c'],
            ['إسطنبول', 'Istanbul', 'photo-1524231757912-21f4fe3a7200'],
            ['القاهرة', 'Cairo', 'photo-1539768942893-daf53e448371'],
            ['لندن', 'London', 'photo-1513635269975-59663e0ac1ad'],
            ['باريس', 'Paris', 'photo-1502602898657-3e91760cbb34'],
            ['بانكوك', 'Bangkok', 'photo-1508004680771-708b02aabdc0'],
        ];
        $promos = [
            [
                'رحلات أكثر، وجهات أبعد',
                'More routes, more places',
                'استكشف مدنًا جديدة بأسعار تجريبية واضحة.',
                'Explore new cities with clear illustrative fares.',
                'flight',
                'photo-1488085061387-422e29b40080',
            ],
            [
                'إقامة تناسب كل رحلة',
                'A stay for every journey',
                'خيارات فنادق في مدن قريبة وبعيدة.',
                'Browse stays in cities near and far.',
                'hotel',
                'photo-1566073771259-6a8506099945',
            ],
            [
                'خطط ليومك المناسب',
                'Find your travel day',
                'قارن الأسعار اليومية من تقويم رحلات الطيران.',
                'Compare daily fares in the flight calendar.',
                'flight',
                'photo-1501785888041-af3ef285b470',
            ],
        ];
        $campaignEn = $this->siteContextService->currentLanguage() === 'en';
        $pageData['shell-3'] = [
            'campaignEn' => $campaignEn ?? null,
            'siteContextService' => $this->siteContextService,
        ];
        $campaignCards = [
            [
                'flight',
                '✈',
                'خطط بدري',
                'PLAN AHEAD',
                'اختار يوم السفر المناسب',
                'Choose your travel day',
                'راجع الرحلات وتواريخ السفر، ثم قارن السعر وشروط التذكرة.',
                'Explore dates, then compare prices and fare conditions.',
                'شوف الرحلات',
                'Explore flights',
            ],
            [
                'hotel',
                '⌂',
                'إقامتك القادمة',
                'YOUR NEXT STAY',
                'رحلتك تبدأ بإقامة مريحة',
                'Find a stay for your trip',
                'استكشف الفنادق المتاحة في وجهتك وراجع تفاصيل الإقامة.',
                'Explore available hotels and review the stay details.',
                'اكتشف الفنادق',
                'Explore hotels',
            ],
            [
                'guide',
                '☷',
                'قبل الإقلاع',
                'BEFORE TAKEOFF',
                'كل التفاصيل في خطة واحدة',
                'Keep the details in one plan',
                'راجع الأمتعة وبيانات المسافرين وخطوات متابعة الحجز.',
                'Review baggage, traveler details and booking management.',
                'اقرأ دليل السفر',
                'Read the travel guide',
            ],
        ];
        foreach ($campaignCards as $c) {
            $target = $c[0] === 'guide' ? $this->siteContextService->url('/guide') : $this
                ->siteContextService->url('/search', [ 'kind' => $c[0]]);
            $pageData['c-rows7'][] = [
                'target' => $target ?? null,
                'c' => $c ?? null,
                'campaignEn' => $campaignEn ?? null,
            ];
        }
        $pageData['content'] = true;
        $plannerEn = $this->siteContextService->currentLanguage() === 'en';
        $plannerOffers = $this->connection->table('offers')
            ->where('active', 1)
            ->where('kind', 'flight')
            ->orderByRaw('city_from, city_to, id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $plannerOrigins = [];
        $plannerRoutes = [];
        foreach ($plannerOffers as $plannerOffer) {
            $origin = trim((string) $plannerOffer['city_from']);
            if ($origin !== '') {
                $plannerOrigins[$origin] = true;
            }
            $plannerRoutes[] = [
                'from' => $origin,
                'to' => (string) $plannerOffer['city_to'],
                'price' => (float) $this->flightPlansService->flightLowestPrice($plannerOffer, date('Y-m-d')),
                'offer' => $plannerOffer,
            ];
        }
        $plannerCityLabels = [];
        $plannerAirportFile = public_path('assets/airports.json');
        $plannerAirportData = is_readable($plannerAirportFile) ? json_decode((string) file_get_contents($plannerAirportFile), true) : [];
        foreach (is_array($plannerAirportData) ? $plannerAirportData : [] as $airport) {
            $city = trim((string) ($airport['ar'] ?? ''));
            if ($city === '') {
                $city = trim((string) ($airport['city'] ?? ''));
            }
            if ($city === '') {
                continue;
            }
            $plannerOrigins[$city] = true;
            $englishCity = trim((string) ($airport['city'] ?? ''));
            $plannerCityLabels[$city] = $plannerEn && $englishCity !== '' ? $englishCity : $city;
        }
        foreach (array_keys($plannerOrigins) as $city) {
            $plannerCityLabels[$city] ??= $city;
        }
        asort($plannerCityLabels, SORT_NATURAL | SORT_FLAG_CASE);
        $pageData['shell-4'] = [
            'plannerEn' => $plannerEn ?? null,
            'siteContextService' => $this->siteContextService,
        ];
        foreach ($plannerCityLabels as $origin => $originLabel) {
            $pageData['origin-label-rows8'][] = ['origin' => $origin ?? null, 'originLabel' => $originLabel ??
                null];
        }
        $pageData['planner-result-summary'] = ['plannerEn' => $plannerEn ?? null];
        foreach ($plannerRoutes as $route) {
            $pageData['route-rows9'][] = [
                'route' => $route ?? null,
                'siteContextService' => $this->siteContextService,
                'plannerEn' => $plannerEn ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $pageData['planner-empty'] = [
            'plannerRoutes' => $plannerRoutes ?? null,
            'plannerEn' => $plannerEn ?? null,
            'siteContextService' => $this->siteContextService,
        ];
        $readyItems = [
            [
                'راجع مستندات السفر',
                'Check travel documents',
                'تأكد من صلاحية الوثائق ومتطلبات وجهتك.',
                'Check document validity and destination requirements.',
            ],
            [
                'اختار التذكرة المناسبة',
                'Choose the right fare',
                'راجع الأمتعة وشروط التغيير والإلغاء.',
                'Review baggage, changes and cancellation terms.',
            ],
            [
                'جهّز بيانات المسافرين',
                'Prepare traveler details',
                'طابق الأسماء مع وثائق السفر قبل التأكيد.',
                'Match traveler names to their travel documents.',
            ],
            [
                'راجع تفاصيل طلبك',
                'Review your booking',
                'تأكد من التواريخ والمطارات وتفاصيل الحجز.',
                'Verify dates, airports and booking details.',
            ],
        ];
        foreach ($readyItems as $i => $item) {
            $pageData['item-rows10'][] = [
                'i' => $i ?? null,
                'plannerEn' => $plannerEn ?? null,
                'item' => $item ?? null,
            ];
        }
        $pageData['script'] = true;
        $pageData['shell-5'] = ['en' => $en ?? null];
        foreach ($promos as $promo) {
            $pageData['promo-rows11'][] = [
                'siteContextService' => $this->siteContextService,
                'promo' => $promo ?? null,
                'en' => $en ?? null,
            ];
        }
        $pageData['shell-2-2'] = ['en' => $en ?? null];
        foreach ($destinations as [$city, $name, $img]) {
            $pageData['item-rows12'][] = [
                'siteContextService' => $this->siteContextService,
                'city' => $city ?? null,
                'img' => $img ?? null,
                'en' => $en ?? null,
                'name' => $name ?? null,
            ];
        }
        $pageData['shell-3-2'] = ['en' => $en ?? null];
        foreach ($featuredHotels as $hotel) {
            $pageData['hotel-rows13'][] = [
                'hotelsReadyService' => $this->hotelsReadyService,
                'hotelsPagesService' => $this->hotelsPagesService,
                'hotel' => $hotel ?? null,
                'travelBookingService' => $this->travelBookingService,
                'siteContextService' => $this->siteContextService,
            ];
        }
        $pageData['content-2'] = true;
        $why = [
            [
                '✈',
                'وجهات متنوعة',
                'More destinations',
                'استكشف رحلات وفنادق تجريبية في مدن كثيرة.',
                'Browse sample flights and stays across many cities.',
            ],
            [
                '▦',
                'تقويم أسعار واضح',
                'Clear fare calendar',
                'قارن أقل سعر تجريبي لكل يوم قبل اختيار رحلتك.',
                'Compare the lowest illustrative fare for each day.',
            ],
            [
                '⌕',
                'بحث سهل',
                'Simple search',
                'صفِّ نتائج الطيران والفنادق حسب وجهتك وتاريخك.',
                'Filter flights and hotels by destination and date.',
            ],
            [
                '◎',
                'تفاصيل منظمة',
                'Organized details',
                'راجع العرض والمقاعد المتاحة تجريبيًا قبل المتابعة.',
                'Review the offer and demo seat count before continuing.',
            ],
            [
                '▣',
                'حجوزاتك في حسابك',
                'Bookings in your account',
                'تابع تفاصيل الطلب واحفظ مستنده التجريبي.',
                'Review your booking and save its demo document.',
            ],
            [
                '◇',
                'العربية والإنجليزية',
                'Arabic and English',
                'تنقل بين اللغتين في صفحات الموقع.',
                'Switch between Arabic and English throughout the site.',
            ],
        ];
        $benefits = [
            [
                '◈',
                'كل خياراتك في مكان واحد',
                'Your options in one place',
                'ابحث عن رحلة أو فندق وقارن النتائج من الصفحة نفسها.',
                'Search flights or hotels and compare the results in one place.',
            ],
            [
                '▤',
                'اعرف السعر قبل المتابعة',
                'See the price before continuing',
                'يعرض الموقع السعر التجريبي لليوم المختار في تفاصيل الحجز.',
                'The selected day’s illustrative fare carries through to booking.',
            ],
            [
                '↗',
                'اختر يوم السفر المناسب',
                'Choose the right travel day',
                'تنقل بين الأيام في تقويم رحلات الطيران بضغطة واحدة.',
                'Move between flight dates with a single click in the fare calendar.',
            ],
            [
                '✓',
                'خطوات حجز واضحة',
                'A clear booking flow',
                'راجع بيانات المسافرين والطلب قبل تأكيد الحجز التجريبي.',
                'Review traveler and booking details before confirming a demo order.',
            ],
        ];
        $questions = $this->homeFaqService->homeFaq();
        $pageData['shell-4-2'] = ['en' => $en ?? null];
        foreach ($why as $item) {
            $pageData['item-rows14'][] = ['item' => $item ?? null, 'en' => $en ?? null];
        }
        $pageData['shell-5-2'] = ['en' => $en ?? null];
        foreach ($benefits as $item) {
            $pageData['item-rows15'][] = ['item' => $item ?? null, 'en' => $en ?? null];
        }
        $pageData['shell-6'] = ['en' => $en ?? null];
        foreach ($questions as $item) {
            $pageData['item-rows16'][] = ['en' => $en ?? null, 'item' => $item ?? null];
        }
        $pageData['content-3'] = true;

        return $this->portalLayoutService->page('الرئيسية', $this->views->make(
            'site.site-pages.show-home.page-markup',
            ['sections' => $pageData ?? []],
        ));
    }

    public function showMissing(): Response
    {
        $this->response->setStatusCode(404);

        return $this->portalLayoutService->page(
            'غير موجود',
            $this->views->make('site.site-pages.show-missing.shell')
        );
    }
}
