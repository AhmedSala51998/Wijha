{{-- @preserve-markup --}}
<form method="post">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <input type="hidden" name="ticket" value="{!! $id !!}">
    <label>{!! $bookingLifecycleService->text('travel.your_message') !!}
        <textarea name="body" required minlength="3" maxlength="4000">
        </textarea>
    </label>
    <button class="btn">{!! $bookingLifecycleService->text('travel.send_reply') !!}
    </button>
</form>
