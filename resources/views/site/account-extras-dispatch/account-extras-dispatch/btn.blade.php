{{-- @preserve-markup --}}
</select>
</label>
<label>{!! $bookingLifecycleService->text('travel.current_password') !!}
    <input type="password" name="current_password" required autocomplete="current-password">
</label>
<label>{!! $bookingLifecycleService->text('travel.new_password_optional') !!}
    <input type="password" name="new_password" minlength="12" autocomplete="new-password">
</label>
<label>{!! $bookingLifecycleService->text('travel.confirm_new_password') !!}
    <input type="password" name="confirm" autocomplete="new-password">
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.save') !!}
</button>
</form>
