{{-- @preserve-markup --}}
<div class="account-booking-itinerary">
    @foreach($journeys as $journey)
        <section class="account-booking-itinerary-item">
            <div class="account-booking-itinerary-title" dir="ltr">
                {{ $journey['fromCode'] }} → {{ $journey['toCode'] }}
                @if($journey['fareName'] !== '') · {{ $journey['fareName'] }}@endif
            </div>
            <div class="account-booking-itinerary-panel">
                <div class="account-booking-itinerary-facts">{!! $journey['facts'] !!}</div>
                <header class="account-booking-flight-carrier">
                    <span class="account-booking-airline-logo">
                        <img src="{{ $journey['airlineLogo'] }}" alt="{{ $journey['airline'] }}" loading="lazy"
                            onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                        <span class="account-booking-airline-fallback" hidden>{{ $journey['airlineCode'] }}</span>
                    </span>
                    <div>
                        <strong>{{ $journey['airline'] }}</strong>
                        <span dir="ltr">{{ $journey['flightNumber'] }} · {{ $journey['duration'] }}</span>
                    </div>
                </header>
                <div class="account-booking-flight-route">
                    <div class="account-booking-flight-point">
                        <strong dir="ltr">{{ $journey['fromCode'] }}</strong>
                        <span>{{ $journey['fromAirport'] }}</span>
                        <time dir="ltr">{{ $journey['departure']->format('H:i Y-m-d') }}</time>
                        <small>صالة المغادرة: {{ $journey['fromTerminalName'] !== '' ? $journey['fromTerminalName'] : 'غير محددة' }}
                            @if($journey['fromTerminalNumber'] !== '') · رقم {{ $journey['fromTerminalNumber'] }}@endif
                        </small>
                    </div>
                    <span class="account-booking-flight-arrow" aria-hidden="true">→</span>
                    <div class="account-booking-flight-point">
                        <strong dir="ltr">{{ $journey['toCode'] }}</strong>
                        <span>{{ $journey['toAirport'] }}</span>
                        <time dir="ltr">{{ $journey['arrival']->format('H:i Y-m-d') }}</time>
                        <small>صالة الوصول: {{ $journey['toTerminalName'] !== '' ? $journey['toTerminalName'] : 'غير محددة' }}
                            @if($journey['toTerminalNumber'] !== '') · رقم {{ $journey['toTerminalNumber'] }}@endif
                        </small>
                    </div>
                </div>
                <p class="account-booking-local-time">الأوقات بالتوقيت المحلي لكل مطار.</p>
            </div>
        </section>
    @endforeach
</div>
