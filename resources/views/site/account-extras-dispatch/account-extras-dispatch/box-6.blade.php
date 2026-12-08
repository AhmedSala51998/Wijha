{{-- @preserve-markup --}}
<form class="box form-grid" method="post">{!! $bookingLifecycleService->formToken() !!}
    <label>{!! $bookingLifecycleService->text('travel.offer_id') !!}
        <input type="number" name="offer_id" min="1" 
            value="{!! (int) ($input->query("offer_id") ?? 0) !!}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.date') !!}
        <input type="date" name="date" min="{!! date("Y-m-d") !!}" 
            value="{{ $siteContextService->validDate((string) ($input->query('date') ?? '')) && 
            $input->query('date') >= date('Y-m-d') ? $input->query('date') : '' }}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.notify_at_this_price_or_below_sar') !!}
        <input type="number" name="target" min="1" step="0.01" required>
    </label>
    <button class="btn">{!! $bookingLifecycleService->text('travel.create_alert') !!}
    </button>
</form>
