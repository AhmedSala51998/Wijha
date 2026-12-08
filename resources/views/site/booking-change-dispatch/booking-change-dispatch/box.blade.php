{{-- @preserve-markup --}}
<div class="box change-costs">
    <p>{!! $bookingLifecycleService->text('travel.current_booking') !!}{!! 
        $travelBookingService->money($b['total']) !!}
    </p>
    <p>{!! $bookingLifecycleService->text('travel.change_fee') !!}{!! 
        $travelBookingService->money($quote['fee']) !!}
    </p>
    <strong>{!! $bookingLifecycleService->text('travel.new_total_before_extras') !!}{!! 
        $travelBookingService->money($quote['total']) !!}
    </strong>
</div>
<form class="box" method="post">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <input type="hidden" name="plan" 
        value="{{ $token }}">{!! $baggageCheckoutService->baggageCheckout($plan) !!}{!! 
        $flightMealsService->mealCheckout($plan) !!}
    <label>{!! $bookingLifecycleService->text('travel.reason_for_change') !!}
        <textarea name="reason" required minlength="3" maxlength="1000">
        </textarea>
    </label>
    <button class="btn">{!! $bookingLifecycleService->text('travel.prepare_final_change_quote') !!}
    </button>
</form>
