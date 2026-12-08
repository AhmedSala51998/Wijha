{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="shell section">
    <a class="back" href="/search">← العودة للنتائج
    </a>
    <div class="detail">
        <div class="detail-media">
            <img src="{{ $o['image_url'] }}" alt="{{ $catalog->offer($o, 'title') }}">
        </div>
        <div class="detail-text">
            <span class="badge">{!! $o['kind'] === 'flight' ? 'رحلة طيران' : 'إقامة فندقية' !!}
            </span>
            <h1>{{ $catalog->offer($o, 'title') }}
            </h1>
            <p>{{ $catalog->offer($o, 'description') }}
            </p>
            @if($o['kind'] === 'flight')
                <form class="date-picker" method="get" action="/offer">
                    <input type="hidden" name="id" value="{!! $o['id'] !!}">
                    <label>تاريخ السفر
                        <input type="date" name="date" min="{!! date('Y-m-d') !!}" 
                            value="{{ $selectedDate }}" required>
                    </label>
                    <button class="btn secondary">اعرض المقاعد
                    </button>
                </form>
            @endif(){!! $travelBookingService->seatBadge($o, $selectedDate) !!}
            <div class="note">البيانات والأسعار توضيحية. لا يوجد توافر أو إصدار تذاكر فعلي.
            </div>
            <div class="card-bottom">
                <div>
                    <small>{!! $o['kind'] === 'hotel' ? 'السعر لليلة' : 'السعر للمسافر' !!}
                    </small>
                    <strong>{!! $travelBookingService->money($o['kind'] === 'flight' && $selectedDate !== 
                        '' ? $travelBookingService->demoFlightPrice($o, $selectedDate) : $o['price']) !!}
                    </strong>
                </div>
                @if($o['kind'] !== 'flight' || $selectedDate === '' || 
                    $travelBookingService->remainingSeats($o, $selectedDate) > 0)
                    <a class="btn" 
                        href="{{ $siteContextService->url('/checkout', [ 'slug' => $travelBookingService->publicOfferSlug((int) $o['id']), 
                        'date' => $selectedDate, 'end' => $selectedEnd, 'guests' => $selectedGuests]) 
                        }}">متابعة الحجز ←
                    </a>
                @else()
                    <span class="btn secondary" aria-disabled="true">المقاعد مكتملة
                    </span>
                @endif()
            </div>
        </div>
    </div>
</section>
