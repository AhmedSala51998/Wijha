{{-- @preserve-markup --}}
<label class="hotel-coordinate-readonly">{!! $bookingLifecycleService->serviceText(...$label) !!}
    <input name="extra_{!! $key !!}" type="text" inputmode="decimal" value="{{ $d[$key] ?? "" }}" readonly 
        aria-readonly="true" 
        placeholder="{{ $bookingLifecycleService->text('travel.filled_automatically_from_the_map') }}">
</label>
