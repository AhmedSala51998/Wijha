{{-- @preserve-markup --}}
@if($o['kind'] === 'hotel')
    </select>
    </label>
@endif()
@if($o['kind'] === 'flight')
    <small class="checkout-guest-change-hint">
        {{ app()->getLocale() === 'en'
            ? 'The fare updates while keeping your selected flight and travel date. Infants must travel with an adult.'
            : 'يتحدث السعر مع الاحتفاظ برحلتك وتاريخها. يجب أن يصاحب كل رضيع بالغ.' }}
    </small>
@endif()
</div>
<h2>{!! $o['kind'] === 'hotel' ? 'بيانات الضيوف' : 'بيانات جوازات المسافرين' !!}
</h2>
<p 
    class="muted">{!! $o['kind'] === 'hotel' ? 'نحتاج أسماء الضيوف فقط لهذه الإقامة التجريبية.' : 'نفحص 
    صيغة رقم الجواز والتواريخ فقط، ولا يمكن التأكد من أن الجواز حقيقي أو ' . 'مقبول للسفر. لا تدخل بيانات 
    حقيقية في نسخة تجريبية عامة.' !!}
</p>
<div id="passengers" data-passport-language="{{ $isEnglish ? 'en' : 'ar' }}">
</div>
@if($o['kind'] === 'flight'){!! $baggageCheckoutService->baggageCheckout($flightBookingPlan) !!}{!! 
    $flightMealsService->mealCheckout($flightBookingPlan) !!}
@endif()
<button class="btn full">متابعة إلى الدفع التجريبي ←
</button>
</form>
<aside class="box summary flight-checkout-summary">
    <h2>{!! $bookingLifecycleService->text('travel.booking_summary') !!}
    </h2>
