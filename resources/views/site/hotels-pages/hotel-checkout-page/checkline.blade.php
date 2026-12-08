{{-- @preserve-markup --}}
</div>
<label class="checkline hotel-policy-accept">
    <input type="checkbox" name="accept_policy" 
        value="1" required> {{ 
        $bookingLifecycleService->text('travel.i_have_read_and_agree_to_the_stay_and_room_policies') }}
</label>
<button 
    class="btn full hotel-checkout-submit">{{ 
    $bookingLifecycleService->text('travel.continue_to_demo_payment') }} 
    <span aria-hidden="true">→
    </span>
</button>
</form>
<aside 
    class="hotel-checkout-summary">{!! $hotelsService->bookedHotelSummary(["flight_details" => 
    json_encode($hotelsService->hotelSnapshot($room, $stay, $quote))]) !!}
</aside>
</div>
</section>
