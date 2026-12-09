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
            <style>
                @page{size:A4;margin:12mm}
                *{box-sizing:border-box}
                body{font-family:dejavusans,Arial,sans-serif;background:#fff;color:#123247;font-size:10pt;margin:0}
                .toolbar{display:none!important}.sheet{width:auto;max-width:none;min-height:0;margin:0;padding:0;box-shadow:none;overflow:visible;background:#fff}
                .sheet header{display:table;width:100%;table-layout:fixed;border-bottom:4px solid #ffbf5d;padding-bottom:18px}
                .sheet header>.brand,.sheet header>.document-kind{display:table-cell;vertical-align:middle}
                .sheet header>.document-kind{text-align:{{ $pdfEnglish ? 'right' : 'left' }}}
                .brand{display:table;width:auto;font-size:25px}.brand .mark,.brand>span:last-child{display:table-cell;vertical-align:middle}
                .brand{font-weight:bold;color:#123247}.brand small,.document-kind span{display:block;margin-top:3px;color:#657f8c;font-size:8pt;letter-spacing:1px}
                .brand .mark{width:47px;height:47px;text-align:center;border-radius:10px;background:#ffbf5d;color:#0b3049}.mark svg{width:34px;height:34px;fill:currentColor}
                .document-kind strong{font-size:17px;color:#123247}.watermark{display:none}
                .highlight{display:table;width:100%;table-layout:fixed;margin:20px 0;padding:16px 20px;background:#eaf4f7;border-radius:12px}
                .highlight>div{display:table-cell;width:50%;vertical-align:middle}.route{display:table;width:100%;table-layout:fixed;padding:13px 0 20px}
                .highlight small,.route small,.grid small,.passenger-document small{display:block;margin-bottom:5px;color:#657f8c;font-size:8pt}
                .highlight strong{font-size:15pt;color:#123247}.route{border-bottom:1px dashed #aac3cf}
                .route>div{display:table-cell;vertical-align:middle;text-align:center}.route strong{font-size:22pt;color:#123247}.plane{color:#ca881a;text-align:center}.plane span{display:block;color:#647f8f;font-size:8pt}
                .grid,.closing{display:table;width:100%;table-layout:fixed;padding:18px 0}
                .grid{border-bottom:1px solid #e5edf0}.grid strong{display:block;color:#123247;font-size:12pt}
                .grid>div,.closing>.document-contact,.closing>.document-total{display:table-cell;width:50%;vertical-align:top}
                .plane{font-size:0;color:#ca881a}.plane svg{width:30px;height:30px}.passengers{padding:14px 0}.passengers h2{margin:0 0 8px;color:#123247;font-size:14pt}.passengers>div{display:table;width:100%;padding:8px 0;border-bottom:1px solid #eef2f4}
                .passengers>div>span,.passengers>div>.passenger-document{display:table-cell;vertical-align:middle}
                .passengers>div>span{padding:6px 9px;border-radius:7px;background:#e8f2f6;color:#123247;font-weight:bold}
                .passenger-document{padding:0 8px;color:#123247}.passenger-document strong{font-size:10pt}
                .closing{margin:14px 0 20px}.document-contact{padding:14px;border:1px solid #dce9ee;border-radius:12px;background:#f7fbfc;color:#123247}
                .document-contact h2{margin:0 0 8px;font-size:13pt}.document-contact-row{padding:7px 0;border-top:1px solid #e0eaef}
                .document-contact-row small{display:block;color:#657f8c;font-size:8pt}.document-contact-row strong{display:block;color:#123247;font-size:10pt;overflow-wrap:anywhere}
                .document-total{padding:12px;color:#123247}.document-total strong{font-size:18pt;color:#0b5875}
                .sheet footer{padding:14px;border:1px solid #f0d59e;border-radius:10px;background:#fff4df;color:#694c1d}.sheet footer strong{font-size:12pt}.sheet footer p{line-height:1.5;margin:8px 0}.sheet footer span{font-size:8pt;font-weight:bold}
                .booked-flight-summary-card{display:block!important;padding:18px!important;border:1px solid #d5dce0!important;border-radius:22px!important;background:#fff!important;box-shadow:none!important}
                .booked-flight-summary-head,.booked-flight-leg-head{display:table!important;width:100%;table-layout:fixed}
                .booked-flight-summary-head>*,.booked-flight-leg-head>div{display:table-cell;vertical-align:middle}
                .booked-flight-journey{display:table!important;width:100%;table-layout:fixed;background:#fff!important;border-color:#d5dce0!important}
                .booked-flight-journey>.booked-flight-point,.booked-flight-journey>.booked-flight-route-line{display:table-cell;vertical-align:middle}
                .booked-flight-journey>.booked-flight-point{width:38%}.booked-flight-journey>.booked-flight-route-line{width:24%}
                .booked-flight-leg-facts{display:table;width:100%;table-layout:fixed}.booked-flight-leg-facts>div{display:table-cell;width:50%;vertical-align:top}
                .booked-flight-summary-card,.booked-flight-leg-card,.booked-flight-facts{color:#173b4c!important}
                .booked-flight-summary-card h2,.booked-flight-leg-card h3,.booked-flight-point strong{color:#123247!important}
                .booked-flight-summary-kicker,.booked-flight-leg-index,.booked-flight-point b{color:#075e73!important}
                .booked-flight-leg-card{margin:12px 0;padding:14px;border:1px solid #d5dce0;border-radius:15px;background:#f4f7f8}
                .booked-flight-leg-meta strong,.booked-flight-leg-facts>div{padding:7px;border:1px solid #d5dce0;border-radius:8px;background:#fff}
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
