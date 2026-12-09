{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@php($documentLanguage = !empty($pdfAttachment) ? ($pdfLanguage ?? 'ar') : $siteContextService->currentLanguage())
@php($pdfEnglish = !empty($pdfAttachment) && $documentLanguage === 'en')
<!doctype html>
<html lang="{{ $documentLanguage }}" dir="{{ $documentLanguage === 'en' ? 'ltr' : 'rtl' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>{{ $pdfEnglish ? 'Wijha booking document '.$b['reference_code'] : 'مستند الحجز التجريبي '.$b['reference_code'].' | وجهة' }}
        </title>
        @if(!empty($pdfAttachment))
            <style>{!! $travelDocumentCss ?? '' !!}</style>
            <style>
                @page{size:A4;margin:12mm}
                body{font-family:dejavusans,Arial,sans-serif;background:#fff;color:#123247}
                .toolbar{display:none!important}.sheet{width:auto;max-width:none;min-height:0;margin:0;padding:0;box-shadow:none;overflow:visible;background:#fff}
                .sheet header{display:table;width:100%;table-layout:fixed;border-bottom:4px solid #ffbf5d;padding-bottom:18px}
                .sheet header>.brand,.sheet header>.document-kind{display:table-cell;vertical-align:middle}
                .sheet header>.document-kind{text-align:{{ $pdfEnglish ? 'right' : 'left' }}}
                .brand{display:table;width:auto;font-size:25px}.brand .mark,.brand>span:last-child{display:table-cell;vertical-align:middle}
                .brand .mark{width:47px;height:47px;text-align:center}.mark svg{width:34px;height:34px}
                .document-kind strong{font-size:17px}.highlight{display:table;width:100%;table-layout:fixed;margin:20px 0;padding:16px 20px;background:#eaf4f7}
                .highlight>div{display:table-cell;width:50%;vertical-align:middle}.route{display:table;width:100%;table-layout:fixed;padding:13px 0 20px}
                .route>div{display:table-cell;vertical-align:middle;text-align:center}.grid,.closing{display:table;width:100%;table-layout:fixed;padding:18px 0}
                .grid>div,.closing>.document-contact,.closing>.document-total{display:table-cell;width:50%;vertical-align:top}
                .plane{font-size:0;color:#ca881a}.plane svg{width:30px;height:30px}.passengers>div{display:table;width:100%}
                .passengers>div>span,.passengers>div>.passenger-document{display:table-cell;vertical-align:middle}
                .booked-flight-summary-card{display:block!important;padding:18px!important;border:1px solid #d5dce0!important;border-radius:22px!important;background:#fff!important;box-shadow:none!important}
                .booked-flight-summary-head,.booked-flight-leg-head{display:table!important;width:100%;table-layout:fixed}
                .booked-flight-summary-head>*,.booked-flight-leg-head>div{display:table-cell;vertical-align:middle}
                .booked-flight-journey{display:table!important;width:100%;table-layout:fixed;background:#fff!important;border-color:#d5dce0!important}
                .booked-flight-journey>.booked-flight-point,.booked-flight-journey>.booked-flight-route-line{display:table-cell;vertical-align:middle}
                .booked-flight-journey>.booked-flight-point{width:38%}.booked-flight-journey>.booked-flight-route-line{width:24%}
                .booked-flight-leg-facts{display:table;width:100%;table-layout:fixed}.booked-flight-leg-facts>div{display:table-cell;width:50%;vertical-align:top}
                .booked-flight-summary-card,.booked-flight-leg-card,.booked-flight-facts{page-break-inside:avoid}
            </style>
        @else
        <script>try{
            document.documentElement.dataset.theme=localStorage.getItem("wijha-theme")==="dark"?"dark":"ligh
            t"}catch(e){document.documentElement.dataset.theme="light"}
        </script>
        <link rel="stylesheet" href="{{ $siteContextService->basePath() }}/assets/flight-connections.css">
        <link rel="stylesheet" href="{{ $siteContextService->basePath() }}/assets/travel-document.css?v=2">
        <script src="{{ $siteContextService->basePath() }}/assets/theme.js" defer>
        </script>
        <script src="{{ $siteContextService->basePath() }}/assets/i18n.js" defer>
        </script>
        @endif
    </head>
    <body>{!! "\n" !!}
        <div class="toolbar">
            <span>لحفظ الملف PDF: اضغط الزر ثم اختر «حفظ بتنسيق PDF» من الطابعة.
            </span>
            <div class="document-toolbar-actions">
                <button type="button" class="document-theme-toggle" data-theme-toggle 
                    aria-label="تفعيل الوضع الداكن" aria-pressed="false">
                    <span class="theme-label">الوضع الداكن
                    </span>
                </button>
                <button onclick="window.print()">طباعة / حفظ PDF
                </button>
            </div>
        </div>{!! "\n" !!}
        <main class="sheet">
            <header>
                <div class="brand">
                    <span class="mark">
                    <svg width="34" height="34" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M8 30 39 8 29 40 23 26Z"/>
                            <circle cx="15" cy="13" r="2"/>
                        </svg>
                    </span>
                    <span>وجهة
                        <small>WIJHA TRAVEL
                        </small>
                    </span>
                </div>
                <div class="document-kind">
                    <strong>{{ $pdfEnglish ? ($flight ? 'Flight document' : 'Stay document') : ($flight ? 'مستند رحلة' : 'مستند إقامة') }}
                    </strong>
                    <span>TRAVEL RESERVATION SUMMARY
                    </span>
                </div>
            </header>{!! "\n" !!}
            <div class="watermark">تجريبي · DEMO
            </div>
            <div class="highlight">
                <div>
                    <small>{{ $pdfEnglish ? 'BOOKING REFERENCE' : 'رقم مرجع الطلب / BOOKING REFERENCE' }}
                    </small>
                    <strong dir="ltr">{{ $b['reference_code'] }}
                    </strong>
                </div>
                <div>
                    <small>{{ $pdfEnglish ? 'BOOKING STATUS' : 'حالة الطلب' }}
                    </small>
                    <strong>{{ ($pdfEnglish ? ['paid' => 'Paid', 'paid_demo' => 'Completed', 'company_credit' => 'Confirmed on customer credit', 'pending_payment' => 'Awaiting payment', 'cancelled' => 'Cancelled'] : ['paid' => 'مدفوع', 'paid_demo' => 'مكتمل تجريبيًا', 'company_credit' => 'على حساب العميل', 'pending_payment' => 'بانتظار الدفع', 'cancelled' => 'ملغي'])[$b['status']] ?? $b['status'] }}
                    </strong>
                </div>
            </div>{!! "\n" !!}
            <div class="route">
                <div>
                    <small>{{ $pdfEnglish ? ($flight ? 'DEPARTURE CITY' : 'CITY') : ($flight ? 'مدينة المغادرة' : 'المدينة') }}
                    </small>
                    <strong>{{ $flight ? $catalog->offer($b, 'city_from', false) ?: 'غير محدد' : $catalog->offer($b, 'city_to', false) }}
                    </strong>
                </div>
                @if($flight)
                    <div class="plane">
                        @if(!empty($pdfAttachment))
                            <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><path fill="#ca881a" d="M30 14.2 18.7 12 12 2.4c-.6-.9-2-.5-2 .6l.2 8.2L3 9.9c-1.2-.2-1.8 1.4-.8 2.1l7.9 5.5v7.3c0 1.1 1.4 1.5 2 .6l4-5.8 8.4 1.4c1.1.2 1.7-1.2.9-2l-4.3-4.1 8.7-1.1c1.3-.2 1.4-1.9.2-2.2Z"/></svg>
                        @else
                            <b class="plane-symbol" aria-hidden="true">✈</b>
                        @endif
                        <span>{{ $pdfEnglish ? 'Flight itinerary' : 'رحلة تجريبية' }}
                        </span>
                    </div>
                    <div>
                        <small>{{ $pdfEnglish ? 'ARRIVAL CITY' : 'مدينة الوصول' }}
                        </small>
                        <strong>{{ $catalog->offer($b, 'city_to', false) }}
                        </strong>
                    </div>
                @endif()
            </div>{!! "\n" !!}
            <div class="grid">
                <div>
                    <small>{{ $pdfEnglish ? ($flight ? 'TRAVEL DATE' : 'CHECK-IN') : ($flight ? 'تاريخ السفر' : 'الوصول') }}
                    </small>
                    <strong>{{ $b['travel_date'] }}
                    </strong>
                </div>
                @if(!$flight)
                    <div>
                        <small>{{ $pdfEnglish ? 'CHECK-OUT' : 'المغادرة' }}
                        </small>
                        <strong>{{ $b['end_date'] ?? '—' }}
                        </strong>
                    </div>
                @endif()
                <div>
                    <small>{{ $pdfEnglish ? ($flight ? 'TRAVELERS' : 'GUESTS') : ($flight ? 'عدد المسافرين' : 'عدد الضيوف') }}
                    </small>
                    <strong>{{ $b['guests'] }}
                    </strong>
                </div>
                <div>
                    <small>{{ $pdfEnglish ? 'OFFER' : 'اسم العرض' }}
                    </small>
                    <strong>{{ $catalog->offer($b, 'title', false) }}
                    </strong>
                </div>
            </div>{!! "\n" !!}{!! $flightPlansService->bookedFlightSummary($b) !!}{!! 
                $travelSeatsService->bookedSeatsHtml($b) !!}{!! $hotelsService->bookedHotelSummary($b) !!}
            <section class="passengers">
                <h2>{!! $flight ? 'بيانات المسافرين' : 'بيانات الضيوف' !!}
                </h2>
