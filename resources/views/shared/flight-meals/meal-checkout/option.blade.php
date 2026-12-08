{{-- @preserve-markup --}}
<option data-meal-price="{{ $r['price'] }}" 
    value="{{ $r['code'] }}"{!! $chosen ? ' selected' : '' !!}>{{ $name }} · {!! 
    $travelBookingService->money($r['price']) !!}
</option>
