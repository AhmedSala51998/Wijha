{{-- @preserve-markup --}}
</select>
</label>
<label>{!! $bookingLifecycleService->text('travel.support_reply') !!}
    <textarea name="body" minlength="3" maxlength="4000">
    </textarea>
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.save_reply') !!}
</button>
</form>
</details>
