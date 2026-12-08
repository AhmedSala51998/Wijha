{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<div class="flight-fare" data-fare="{{ $key }}" data-checked-bag="{!! $fare['checked_bag'] !!}">
    <div class="fare-top">
        <strong>{!! $travelBookingService->money($fare['price']) !!}
        </strong>
        <h4>{{ $catalog->display($fare['name'] ?? '', $fare['name_en'] ?? null) }}
        </h4>
        <small>السعر للمسافر · شامل الرسوم التجريبية
        </small>
        @if($left === null || $left >= $plan['travelers']['adults'] + $plan['travelers']['children'])
            <form method="post" action="/flight-select">
                <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                <input type="hidden" name="plan" value="{{ $planToken }}">
                <input type="hidden" name="step" value="{!! $step !!}">
                <input type="hidden" name="offer_id" value="{!! $o['id'] !!}">
                <input type="hidden" name="fare" value="{{ $key }}">
                <button class="fare-select" type="submit">اختيار
                </button>
            </form>
        @else()
            <span class="fare-select unavailable">المقاعد مكتملة
            </span>
        @endif()
    </div>
    <div class="fare-baggage">
        <div>{!! $flightsService->flightLuggage(false) !!}
            <span>أمتعة المقصورة
            </span>
            <strong>{!! $fare['cabin_bag'] !!} كجم
            </strong>
        </div>
        <div>{!! $flightsService->flightLuggage(true) !!}
            <span>أمتعة السفر
            </span>
            <strong>{!! $fare['checked_bag'] > 0 ? $fare['checked_bag'] . ' كجم' : 'غير مشمولة' !!}
            </strong>
        </div>
    </div>
    <dl class="fare-rules">
        <div>
            <dt>{!! $flightsService->flightIcon('calendar') !!} الإلغاء
            </dt>
            <dd>{{ $catalog->display($fare['cancel'] ?? '', $fare['cancel_en'] ?? null) }}
            </dd>
        </div>
        <div>
            <dt>{!! $flightsService->flightIcon('calendar') !!} تغيير التاريخ
            </dt>
            <dd>{{ $catalog->display($fare['change'] ?? '', $fare['change_en'] ?? null) }}
            </dd>
        </div>
        <div>
            <dt>{!! $flightsService->flightIcon('seat') !!} اختيار المقعد
            </dt>
            <dd>{{ $catalog->display($fare['seat'] ?? '', $fare['seat_en'] ?? null) }}
            </dd>
        </div>
    </dl>
    <p class="fare-meal-policy">{{ $flightMealsService->flightMealPolicy($fare) }}
    </p>
    <small class="fare-policy-note">شروط توضيحية لفئة تجريبية
    </small>
</div>
