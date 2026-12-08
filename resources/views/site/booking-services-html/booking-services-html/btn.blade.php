{{-- @preserve-markup --}}
<form method="post" action="{{ route('site.booking_service_request', request()->query()) }}">{!! $bookingLifecycleService->formToken($id) !!}
    <label>{!! $bookingLifecycleService->text('travel.request_type') !!}
        <select name="type">
            <option value="cancel">{!! $bookingLifecycleService->text('travel.cancel_and_demo_refund') !!}
            </option>
            <option value="change">{!! $bookingLifecycleService->text('travel.change_dates') !!}
            </option>
        </select>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.new_travel_check_in_date_for_changes') !!}
        <input type="date" name="date" min="{!! date("Y-m-d") !!}">
    </label>{!! $b["kind"] === "hotel" ? "
    <label>" . $bookingLifecycleService->text('travel.new_check_out_date') . '
        <input type="date" name="end">
    </label>' : "" !!}
    <label>{!! $bookingLifecycleService->text('travel.reason') !!}
        <textarea name="reason" required maxlength="1000">
        </textarea>
    </label>
    <button class="btn">{!! $bookingLifecycleService->text('travel.quote_and_submit_request') !!}
    </button>
</form>
