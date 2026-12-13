{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="shell section booking-page {{ !$flight ? 'hotel-booking-confirmation' : '' }}">{!! "\n " !!}
    <a class="back" href="/my">← العودة إلى طلباتي
    </a>{!! "\n " !!}
    <div class="booking-top">
        <div>
            <span class="eyebrow dark">تفاصيل طلبك · {{ $b['reference_code'] }}
            </span>
            <h1>{!! $paid ? 'تم تسجيل طلبك بنجاح' : 'تفاصيل الطلب' !!}
            </h1>
            <p>يمكنك مراجعة بيانات الحجز ومشاركة ملخصه بعد حفظه PDF.
            </p>
        </div>
        <div class="booking-state {!! $paid ? 'done' : '' !!}">{!! $paid ? '✓ ' : '' !!}{{ $status }}
        </div>
    </div>{!! "\n " !!}
    <div class="booking-layout">
        <div class="booking-main">{!! "\n  " !!}
            <article class="booking-route">
                <div class="booking-route-top">
                    <span>{!! $flight ? '✈ رحلة طيران' : '⌂ إقامة فندقية' !!}
                    </span>
                    <strong>{{ $b['reference_code'] }}
                    </strong>
                </div>
                <h2>{{ $catalog->offer($b, 'title', false) }}
                </h2>
                <div class="booking-stops">
                    <div>
                        <small>{!! $flight ? 'المغادرة' : 'الفندق' !!}
                        </small>
                        <strong>{{ $flight ? $catalog->offer($b, 'city_from', false) ?: 'غير محدد' : $catalog->offer($b, 'city_to', false) }}
                        </strong>
                    </div>
                    @if($flight)
                        <span class="booking-path" aria-hidden="true">✈
                        </span>
                        <div>
                            <small>الوصول
                            </small>
                            <strong>{{ $catalog->offer($b, 'city_to', false) }}
                            </strong>
                        </div>
                    @endif()
                </div>
                <div class="booking-date">
                    <div>
                        <small>{!! $flight ? 'تاريخ السفر' : 'تسجيل الوصول' !!}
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
                        <small>{!! $flight ? 'المسافرون' : 'الضيوف' !!}
                        </small>
                        <strong>{{ $b['guests'] }}
                        </strong>
                    </div>
                </div>
            </article>{!! "\n  " !!}{!! $bookingServicesHtmlService->bookingServicesHtml($b) !!}{!! 
                $travelSeatsService->bookedSeatsHtml($b) !!}{!! 
                $travelDiscountsService->bookingDiscountForm($b) !!}  {!! 
                $flightPlansService->bookedFlightSummary($b) !!}{!! $hotelsService->bookedHotelSummary($b) 
                !!}  
            <article class="box booking-card">
                <h2>{!! $flight ? 'المسافرون' : 'الضيوف' !!}
                </h2>
                <div class="booking-people">
