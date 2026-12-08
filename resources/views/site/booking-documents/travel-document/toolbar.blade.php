{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<!doctype html>
<html lang="{{ $siteContextService->currentLanguage() }}" 
    dir="{!! $siteContextService->currentLanguage() === 'en' ? 'ltr' : 'rtl' !!}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>مستند الحجز التجريبي {{ $b['reference_code'] }} | وجهة
        </title>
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
                        <svg viewBox="0 0 48 48" aria-hidden="true">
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
                    <strong>{!! $flight ? 'مستند رحلة' : 'مستند إقامة' !!}
                    </strong>
                    <span>TRAVEL RESERVATION SUMMARY
                    </span>
                </div>
            </header>{!! "\n" !!}
            <div class="watermark">تجريبي · DEMO
            </div>
            <div class="highlight">
                <div>
                    <small>رقم مرجع الطلب / BOOKING REFERENCE
                    </small>
                    <strong dir="ltr">{{ $b['reference_code'] }}
                    </strong>
                </div>
                <div>
                    <small>حالة الطلب
                    </small>
                    <strong>{{ ['paid' => 'مدفوع', 'paid_demo' => 'مكتمل تجريبيًا', 'company_credit' => 'على حساب العميل', 'pending_payment' => 'بانتظار الدفع',
                        'cancelled' => 'ملغي'][$b['status']] ?? $b['status'] }}
                    </strong>
                </div>
            </div>{!! "\n" !!}
            <div class="route">
                <div>
                    <small>{!! $flight ? 'مدينة المغادرة' : 'المدينة' !!}
                    </small>
                    <strong>{{ $flight ? $catalog->offer($b, 'city_from', false) ?: 'غير محدد' : $catalog->offer($b, 'city_to', false) }}
                    </strong>
                </div>
                @if($flight)
                    <div class="plane">
                        <b class="plane-symbol" aria-hidden="true">✈
                        </b>
                        <span>رحلة تجريبية
                        </span>
                    </div>
                    <div>
                        <small>مدينة الوصول
                        </small>
                        <strong>{{ $catalog->offer($b, 'city_to', false) }}
                        </strong>
                    </div>
                @endif()
            </div>{!! "\n" !!}
            <div class="grid">
                <div>
                    <small>{!! $flight ? 'تاريخ السفر' : 'الوصول' !!}
                    </small>
                    <strong>{{ $b['travel_date'] }}
                    </strong>
                </div>
                @if(!$flight)
                    <div>
                        <small>المغادرة
                        </small>
                        <strong>{{ $b['end_date'] ?? '—' }}
                        </strong>
                    </div>
                @endif()
                <div>
                    <small>عدد {!! $flight ? 'المسافرين' : 'الضيوف' !!}
                    </small>
                    <strong>{{ $b['guests'] }}
                    </strong>
                </div>
                <div>
                    <small>اسم العرض
                    </small>
                    <strong>{{ $catalog->offer($b, 'title', false) }}
                    </strong>
                </div>
            </div>{!! "\n" !!}{!! $flightPlansService->bookedFlightSummary($b) !!}{!! 
                $travelSeatsService->bookedSeatsHtml($b) !!}{!! $hotelsService->bookedHotelSummary($b) !!}
            <section class="passengers">
                <h2>{!! $flight ? 'بيانات المسافرين' : 'بيانات الضيوف' !!}
                </h2>
