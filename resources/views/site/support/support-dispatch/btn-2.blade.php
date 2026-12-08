{{-- @preserve-markup --}}
</select>
</label>
<label>{!! $bookingLifecycleService->text('travel.subject') !!}
    <input name="subject" required minlength="3" maxlength="160">
</label>
<label>{!! $bookingLifecycleService->text('travel.enquiry_details') !!}
    <textarea name="body" required minlength="3" maxlength="4000">
    </textarea>
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.submit_to_support') !!}
</button>
</form>
<div class="account-booking-list">
