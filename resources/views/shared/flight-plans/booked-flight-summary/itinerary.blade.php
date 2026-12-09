{{-- @preserve-markup --}}
<article class="box booking-card booked-flight-summary-card">
    @if(!empty($pdfAttachment))
        <div class="pdf-flight-watermark" aria-hidden="true">تجريبي · DEMO</div>
    @endif
    <div class="booked-flight-summary-head">
        <div>
            <span class="booked-flight-summary-kicker">{{ $isEnglish ? 'Your trip details' : 'تفاصيل رحلتك' }}
            </span>
            <h2>{{ $isEnglish ? 'Flight itinerary' : 'تفاصيل رحلات الطيران' }}
            </h2>
        </div>
        <span 
            class="booked-flight-passenger-count">{{ $t['adults'] }} {{ $isEnglish ? 'adult' : 'بالغ' }} · {{ $t['children'] }} {{ $isEnglish ? 'children' : 'طفل' }} · {{ 
            $t['infants'] }} {{ $isEnglish ? 'infants' : 'رضيع' }}
        </span>
    </div>
    @foreach($journeys as $journey)
        @include('shared.flight-plans.booked-flight-summary.leg', $journey)
    @endforeach()
<p 
    class="muted booked-flight-baggage-note">{{ $isEnglish
        ? 'Baggage allowances apply to each booked flight separately and should not be combined. Infant baggage is not included unless stated in the fare rules.'
        : 'الأوزان حسب الفئة المحجوزة لكل رحلة؛ لا تُجمع أوزان الرحلات المختلفة. لا يُفترض وجود أمتعة إضافية للرضيع ما لم تُذكر في شروط التذكرة.' }}
</p>
</article>
