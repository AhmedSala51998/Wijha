{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="admin-booking-detail">
    <a class="admin-booking-back" 
        href="/admin/bookings">{!! $adminIcon('chevron') !!} العودة إلى الحجوزات
    </a>
    <header class="admin-booking-detail-head">
        <div class="admin-booking-heading">
            <span class="admin-booking-reference">{!! $adminIcon('bookings') !!} {{ $b['reference_code'] }}
            </span>
            <h2>{{ $catalog->offer($b, 'title', false) }}
            </h2>
            <p>{{ ($catalog->offer($b, 'city_from', false) ? $catalog->offer($b, 'city_from', false) . ' ← ' : '') . $catalog->offer($b, 'city_to', false) }}
            </p>
        </div>
        <div class="admin-booking-total">
            <small>إجمالي الحجز
            </small>
            <strong>{!! $travelBookingService->money($b['total']) !!}
            </strong>
            <span class="admin-booking-state {{ $b['status'] }}">{{ $adminStatus($b['status']) }}
            </span>
        </div>
    </header>
    <div class="admin-booking-facts">
        <article>
            <span class="admin-booking-fact-icon">{!! $adminIcon('users') !!}
            </span>
            <div>
                <small>صاحب الحجز
                </small>
                <strong>{{ $b['contact_name'] }}
                </strong>
                <span>{{ $b['contact_email'] }}
                </span>
                <span>{{ $b['contact_phone'] }}
                </span>
            </div>
        </article>
        <article>
            <span class="admin-booking-fact-icon">{!! $adminIcon('calendar') !!}
            </span>
            <div>
                <small>تاريخ السفر
                </small>
                <strong>{{ $b['travel_date'] }}
                </strong>
                <span>{{ $b['kind'] === 'flight' ? 'رحلة طيران' : 'إقامة فندقية' }}
                </span>
            </div>
        </article>
        <article>
            <span class="admin-booking-fact-icon">{!! $adminIcon('wallet') !!}
            </span>
            <div>
                <small>حالة الدفع
                </small>
                <strong>{{ $b['payment_status'] ?? 'لم يبدأ' }}
                </strong>
                <span>{{ $b['method'] ?? 'طريقة الدفع غير محددة' }}
                </span>
            </div>
        </article>
    </div>
    <div 
        class="admin-booking-product">{!! $flightPlansService->bookedFlightSummary($b) !!}{!! 
        $travelSeatsService->bookedSeatsHtml($b) !!}{!! $hotelsService->bookedHotelSummary($b) !!}
    </div>
    <section class="admin-booking-passengers">
        <div class="admin-booking-section-heading">
            <div>
                <span class="eyebrow dark">بيانات المسافرين
                </span>
                <h3>المسافرون
                </h3>
            </div>
            <span class="admin-booking-passenger-count">{!! count($passengers) !!}
            </span>
        </div>
        @if(!$passengers)
            <p class="admin-booking-no-passengers">لا توجد بيانات مسافرين مسجلة لهذا الحجز.
            </p>
        @endif()
