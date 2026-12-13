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
                .sheet header{display:table;width:100%;table-layout:fixed;border-bottom:4px solid #ffbf5d;padding:0 0 18px}
                .sheet header>.brand,.sheet header>.document-kind{display:table-cell;vertical-align:middle}
                .sheet header>.brand{width:56%;text-align:{{ $pdfEnglish ? 'left' : 'right' }}}
                .sheet header>.document-kind{width:44%;text-align:{{ $pdfEnglish ? 'right' : 'left' }};white-space:nowrap}
                /* mPDF can shrink nested auto-width tables to a few pixels. Keep
                   every brand column explicit so the wordmark never wraps vertically. */
                .pdf-brand-table{width:250px!important;table-layout:fixed;border-collapse:collapse;direction:{{ $pdfEnglish ? 'ltr' : 'rtl' }}}
                .pdf-brand-table td{padding:0;vertical-align:middle}
                .pdf-brand-table .mark{width:52px;height:52px;text-align:center;border-radius:11px;background:#ffbf5d;color:#0b3049}
                .pdf-brand-table .mark svg{display:block;width:34px;height:34px;margin:auto;fill:#0b3049}
                .pdf-brand-copy{width:198px;padding:0 12px!important;text-align:{{ $pdfEnglish ? 'left' : 'right' }};white-space:nowrap;color:#123247}
                .pdf-brand-copy strong{display:block;margin:0;font-size:22pt;line-height:1.15;color:#123247;white-space:nowrap}
                .pdf-brand-copy small{display:block;margin-top:4px;color:#657f8c;font-size:8pt;letter-spacing:1px;line-height:1.2;white-space:nowrap;direction:ltr}
                .document-kind-title,.document-kind-subtitle{display:block;white-space:nowrap;line-height:1.35}
                .document-kind-subtitle{margin-top:5px;color:#657f8c;font-size:8pt;letter-spacing:1px}
                .brand{font-weight:bold;color:#123247}
                .document-kind-title{font-size:17px;font-weight:bold;color:#123247}
                .watermark{display:none}
                .highlight{display:table;width:100%;table-layout:fixed;margin:20px 0;padding:16px 20px;background:#eaf4f7;border-radius:12px}
                .highlight>div{display:table-cell;width:50%;vertical-align:middle;padding:2px 8px}
                .highlight>div:first-child{text-align:{{ $pdfEnglish ? 'left' : 'right' }}}
                .highlight>div:last-child{text-align:{{ $pdfEnglish ? 'right' : 'left' }}}
                .route{display:table;width:100%;table-layout:fixed;padding:13px 0 20px}
                .highlight small,.route small,.grid small,.passenger-document small{display:block;margin-bottom:5px;color:#657f8c;font-size:8pt}
                .highlight small{line-height:1.5}.highlight strong{display:block;margin-top:4px;font-size:15pt;line-height:1.35;color:#123247;white-space:nowrap}
                .route{border-bottom:1px dashed #aac3cf}
                .route>div{display:table-cell;vertical-align:middle;text-align:center}
                .route>div:first-child{width:42%;text-align:{{ $pdfEnglish ? 'left' : 'right' }}}
                .route>div:last-child{width:42%;text-align:{{ $pdfEnglish ? 'right' : 'left' }}}
                .route>.plane{width:16%;text-align:center}
                .route small{margin-bottom:7px;line-height:1.45}.route strong{display:block;font-size:22pt;line-height:1.3;color:#123247;white-space:normal}
                .plane{color:#ca881a;text-align:center}.plane span{display:block;margin-top:4px;color:#647f8f;font-size:8pt;line-height:1.3}
                .grid{display:block;width:100%;padding:18px 0;border-bottom:1px solid #e5edf0;text-align:{{ $pdfEnglish ? 'left' : 'right' }}}
                .grid>div{display:inline-block;width:48%;padding:7px 0;vertical-align:top;text-align:{{ $pdfEnglish ? 'left' : 'right' }}}
                .grid>div:nth-child(2){text-align:center}.grid>div:nth-child(3){width:100%}
                .grid strong{display:block;color:#123247;font-size:12pt}
                .closing{display:table;width:100%;table-layout:fixed;padding:18px 0}
                .closing>.document-contact,.closing>.document-total{display:table-cell;width:50%;vertical-align:top}
                .plane{font-size:0;color:#ca881a}.plane svg{display:inline-block;width:30px;height:30px;fill:#ca881a;vertical-align:middle}.passengers{padding:14px 0}.passengers h2{margin:0 0 8px;color:#123247;font-size:14pt}.passengers>div{display:table;width:100%;padding:8px 0;border-bottom:1px solid #eef2f4}
                .passengers>div>span,.passengers>div>.passenger-document{display:table-cell;vertical-align:middle}
                .passengers>div>span{padding:6px 9px;border-radius:7px;background:#e8f2f6;color:#123247;font-weight:bold}
                .passenger-document{padding:0 8px;color:#123247}.passenger-document strong{font-size:10pt}
                .closing{margin:14px 0 20px}.document-contact{padding:14px;border:1px solid #dce9ee;border-radius:12px;background:#f7fbfc;color:#123247}
                .document-contact h2{margin:0 0 8px;font-size:13pt}.document-contact-row{padding:7px 0;border-top:1px solid #e0eaef}
                .document-contact-row small{display:block;color:#657f8c;font-size:8pt}.document-contact-row strong{display:block;color:#123247;font-size:10pt;overflow-wrap:anywhere}
                .document-total{padding:12px;color:#123247}.document-total strong{font-size:18pt;color:#0b5875}
                .sheet footer{padding:14px;border:1px solid #f0d59e;border-radius:10px;background:#fff4df;color:#694c1d}.sheet footer strong{font-size:12pt}.sheet footer p{line-height:1.5;margin:8px 0}.sheet footer span{font-size:8pt;font-weight:bold}
                .booked-flight-summary-card{display:block!important;position:relative;margin:12px 0!important;padding:16px!important;border:1px solid #d5dce0!important;border-radius:18px!important;background:#fff!important;box-shadow:none!important;page-break-inside:auto!important}
                .pdf-flight-watermark{position:absolute;top:43%;left:5%;right:5%;z-index:0;color:#123247;font-size:42pt;font-weight:bold;opacity:.055;text-align:center;transform:rotate(-28deg);white-space:nowrap}
                .booked-flight-summary-head,.booked-flight-leg-head{display:table!important;width:100%;table-layout:fixed;padding-bottom:10px;border-bottom:1px solid #d5dce0}
                .booked-flight-summary-head>*,.booked-flight-leg-head>div{display:table-cell;vertical-align:middle}
                .booked-flight-summary-head h2{margin:2px 0 0!important;color:#123247;font-size:14pt!important}
                .booked-flight-summary-kicker,.booked-flight-leg-index{display:block;color:#07879a;font-size:8pt;font-weight:bold}
                .booked-flight-passenger-count{padding:5px 8px;border:1px solid #d5dce0;border-radius:12px;background:#f4f7f8;color:#546d78;font-size:8pt;text-align:center}
                .booked-flight-journey{display:table!important;width:100%;table-layout:fixed;background:#fff!important;border-color:#d5dce0!important}
                .booked-flight-journey>.booked-flight-point,.booked-flight-journey>.booked-flight-route-line{display:table-cell;vertical-align:middle}
                .booked-flight-journey>.booked-flight-point{width:38%}.booked-flight-journey>.booked-flight-route-line{width:24%}
                .booked-flight-leg-facts{display:table;width:100%;table-layout:fixed}.booked-flight-leg-facts>div{display:table-cell;width:50%;vertical-align:top}
                .booked-flight-summary-card,.booked-flight-leg-card,.booked-flight-facts{color:#173b4c!important}
                .booked-flight-summary-card h2,.booked-flight-leg-card h3,.booked-flight-point strong{color:#123247!important}
                .booked-flight-summary-kicker,.booked-flight-leg-index,.booked-flight-point b{color:#075e73!important}
                .booked-flight-leg-card{margin:12px 0;padding:12px;border:1px solid #d5dce0;border-radius:14px;background:#f4f7f8;page-break-inside:auto}
                .booked-flight-leg-head h3{margin:2px 0 0!important;color:#123247;font-size:11pt!important}
                .booked-flight-leg-meta{text-align:{{ $pdfEnglish ? 'right' : 'left' }}}
                .booked-flight-leg-meta strong,.booked-flight-leg-facts>div{padding:7px;border:1px solid #d5dce0;border-radius:8px;background:#fff}
                .booked-flight-leg-meta span{display:block;margin-top:4px;color:#546d78;font-size:8pt}
                .booked-flight-journey{margin:10px 0;padding:10px 6px;border:1px solid #d5dce0!important;border-radius:12px;background:#fff!important;page-break-inside:avoid}
                .booked-flight-point{padding:4px 7px;text-align:center}
                .booked-flight-point small{display:block;color:#546d78;font-size:8pt}
                .booked-flight-point strong{display:block;margin:3px 0;font-size:17pt!important}
                .booked-flight-point b{display:block;font-size:10pt}
                .booked-flight-point span,.booked-flight-point time{display:block;margin-top:3px;color:#546d78;font-size:8pt}
                .booked-flight-route-line{text-align:center;color:#546d78;font-size:8pt}
                .booked-flight-route-line>div{display:table;width:100%;table-layout:fixed;color:#07879a}
                .booked-flight-route-line i{display:table-cell;width:42%;border-top:1px solid #d5dce0;vertical-align:middle}
                .booked-flight-route-line svg{width:17px;height:17px;vertical-align:middle;fill:#07879a;transform:rotate({{ $pdfEnglish ? '90deg' : '-90deg' }})}
                .booked-flight-route-line>span,.booked-flight-route-line>small{display:block;margin:3px 0;font-size:8pt}
                .booked-flight-leg-facts{margin:8px 0;border-spacing:6px 0}
                .booked-flight-leg-facts>div{padding:7px 9px;border:1px solid #d5dce0;border-radius:9px;background:#fff}
                .booked-flight-leg-facts small,.booked-flight-leg-facts strong{display:block}
                .booked-flight-leg-facts small{color:#546d78;font-size:8pt}.booked-flight-leg-facts strong{margin-top:3px;color:#123247;font-size:9pt}
                .booked-flight-facts{margin-top:8px;padding:8px 10px;border-left:3px solid #07879a;border-radius:8px;background:#edf5f7;color:#435f6d;font-size:8pt;line-height:1.5}
                .booked-flight-facts p{margin:3px 0!important;color:#435f6d!important;font-size:8pt}
                .booked-flight-policy{margin-top:7px;color:#546d78;font-size:8pt;line-height:1.5}
                .booked-flight-baggage-note{margin:10px 0 0;padding:9px 11px;border:1px solid #d5dce0;border-radius:9px;background:#f4f7f8;color:#546d78;font-size:8pt;line-height:1.5}
                .booked-flight-leg-card,.booked-flight-leg-facts{page-break-inside:auto}
                .booked-flight-facts{page-break-inside:avoid}
                @if(!$flight)
                .hotel-stay-summary-card{margin:15px 0;padding:0;border:1px solid #d5dce0;border-radius:14px;background:#fff;color:#173b4c;page-break-inside:avoid}
                .hotel-stay-summary-head{display:block;padding:15px 17px 13px;border-bottom:1px solid #d5dce0;background:#f3f8fa;color:#15384c}
                .hotel-stay-summary-kicker{color:#087f98;font-size:8pt;font-weight:bold;letter-spacing:1px}
                .hotel-stay-summary-title h2{margin:4px 0;color:#123247;font-size:14pt}
                .hotel-stay-summary-title p{margin:0;color:#546d78;font-size:9pt}
                .hotel-stay-summary-status{display:inline-block;margin-top:7px;padding:4px 8px;border:1px solid #d5dce0;border-radius:12px;background:#f4f7f8;color:#087f98;font-size:8pt}
                .hotel-stay-summary-facts{display:block;padding:10px 13px}
                .hotel-stay-summary-fact{display:inline-block;width:48%;min-height:48px;margin:0 0 5px;padding:6px;border:1px solid #d5dce0;border-radius:8px;background:#f4f7f8;vertical-align:top}
                .hotel-stay-fact-icon{display:inline-block;width:20px;color:#087f98;vertical-align:middle}
                .hotel-stay-fact-icon svg{width:16px;height:16px;stroke:#087f98;stroke-width:1.7}
                .hotel-stay-summary-fact small{display:block;color:#546d78;font-size:7pt;font-weight:bold}
                .hotel-stay-summary-fact strong{display:block;margin-top:3px;color:#123247;font-size:8pt}
                .hotel-stay-summary-tags{padding:0 13px 9px}
                .hotel-stay-summary-tags span,.hotel-stay-room-allocation span{display:inline-block;margin:2px;padding:4px 6px;border:1px solid #d5dce0;border-radius:8px;color:#546d78;font-size:7pt}
                .hotel-stay-summary-address,.hotel-stay-room-allocation,.hotel-stay-nightly-details,.hotel-stay-price-section{margin:8px 13px;color:#546d78;font-size:8pt}
                .hotel-stay-room-allocation,.hotel-stay-nightly-details,.hotel-stay-price-section .hotel-price-breakdown{padding:8px;border:1px solid #d5dce0;border-radius:8px;background:#f4f7f8}
                .hotel-stay-room-allocation h3{margin:0 0 5px;color:#123247;font-size:9pt}
                .hotel-stay-nightly-details>summary,.hotel-stay-price-section .hotel-price-breakdown>summary{color:#123247;font-weight:bold}
                .hotel-stay-nightly-list>div,.hotel-stay-price-section .hotel-price-lines p{margin:0;padding:5px 0;border-top:1px solid #d5dce0;color:#546d78;font-size:8pt}
                .hotel-stay-nightly-list strong,.hotel-stay-price-section .hotel-price-lines strong{color:#123247}
                .hotel-stay-price-section .hotel-grand-total{display:none}
                .hotel-stay-summary-total{display:block;margin:10px 13px;padding:10px 12px;border:1px solid #e8c778;border-radius:9px;background:#fff8e9;color:#543b14;font-size:10pt;font-weight:bold;line-height:1.8}
                .hotel-stay-summary-total b{float:left;margin-left:18px;color:#123247;font-size:12pt}
                .hotel-stay-summary-policy{margin:7px 13px;padding:0 0 22px;color:#546d78;font-size:8pt;line-height:1.5}
                .hotel-stay-summary-policy strong{display:block;color:#123247}
                @endif
            </style>
        @else
        <script>try{
            document.documentElement.dataset.theme=localStorage.getItem("wijha-theme")==="dark"?"dark":"ligh
            t"}catch(e){document.documentElement.dataset.theme="light"}
        </script>
        <link rel="stylesheet" href="{{ $siteContextService->basePath() }}/assets/flight-connections.css">
        <link rel="stylesheet" href="{{ $siteContextService->basePath() }}/assets/travel-document.css?v=5">
        <script src="{{ $siteContextService->basePath() }}/assets/theme.js" defer>
        </script>
        <script src="{{ $siteContextService->basePath() }}/assets/i18n.js" defer>
        </script>
        @endif
    </head>
    <body class="{{ !$flight ? 'hotel-travel-document' : '' }}">{!! "\n" !!}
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
                @if(!empty($pdfAttachment))
                <div class="brand pdf-brand">
                    <table class="pdf-brand-table"><tr>
                        <td class="mark">
                            <svg width="34" height="34" viewBox="0 0 48 48" aria-hidden="true">
                                <path d="M8 30 39 8 29 40 23 26Z" fill="#0b3049"/>
                                <circle cx="15" cy="13" r="2" fill="#0b3049"/>
                            </svg>
                        </td>
                        <td class="pdf-brand-copy"><strong>وجهة</strong><small>WIJHA TRAVEL</small></td>
                    </tr></table>
                </div>
                @else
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
                @endif
                <div class="document-kind">
                    @if(!empty($pdfAttachment))
                        <div class="document-kind-title">{{ $pdfEnglish ? ($flight ? 'Flight document' : 'Stay document') : ($flight ? 'مستند رحلة' : 'مستند إقامة') }}</div>
                        <div class="document-kind-subtitle">TRAVEL RESERVATION SUMMARY</div>
                    @else
                        <strong>{{ $pdfEnglish ? ($flight ? 'Flight document' : 'Stay document') : ($flight ? 'مستند رحلة' : 'مستند إقامة') }}</strong>
                        <span>TRAVEL RESERVATION SUMMARY</span>
                    @endif
                </div>
            </header>{!! "\n" !!}
            @if(empty($pdfAttachment))
                <div class="watermark">تجريبي · DEMO</div>
            @endif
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
                            <svg width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><g transform="rotate({{ $pdfEnglish ? '90' : '-90' }} 12 12)"><path fill="#ca881a" d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5L21 16Z"/></g></svg>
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
            </div>{!! "\n" !!}{!! $flightPlansService->bookedFlightSummary($b, false, !empty($pdfAttachment)) !!}{!! 
                $travelSeatsService->bookedSeatsHtml($b) !!}{!! $hotelsService->bookedHotelSummary($b) !!}
            <section class="passengers">
                <h2>{!! $flight ? 'بيانات المسافرين' : 'بيانات الضيوف' !!}
                </h2>
