{{-- @preserve-markup --}}
<label>
    <input type="checkbox" name="accept_policy" 
        value="1" required>{!! 
        $bookingLifecycleService->text('travel.i_accept_the_displayed_room_policies') !!}
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.continue_booking') !!}
</button>
</form>
</section>
