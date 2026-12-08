{{-- @preserve-markup --}}
</select>
</label>
<label>{!! $bookingLifecycleService->text('travel.booking_type') !!}
    <select name="type">
        <option value="">{!! $bookingLifecycleService->text('travel.all') !!}
        </option>
        <option 
            value="flight" {!! $kind === 'flight' ? 'selected' : '' !!}>{!! 
            $bookingLifecycleService->text('travel.flights_63c689') !!}
        </option>
        <option 
            value="hotel" {!! $kind === 'hotel' ? 'selected' : '' !!}>{!! 
            $bookingLifecycleService->text('travel.hotels_21bc00') !!}
        </option>
    </select>
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.search') !!}
</button>
<a class="reset-action" href="/my">{!! $bookingLifecycleService->text('travel.reset') !!}
</a>
</form>
<p 
    class="booking-results-count">{!! $bookingLifecycleService->text('travel.matching_bookings') !!}{!! 
    $count !!}
</p>
<div class="account-booking-list">
