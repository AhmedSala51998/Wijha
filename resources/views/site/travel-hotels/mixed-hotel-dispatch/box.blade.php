{{-- @preserve-markup --}}
<form method="post" class="box form-grid">{!! $bookingLifecycleService->formToken() !!}
    <input type="hidden" name="offer_id" value="{!! $oid !!}">
    <input type="hidden" name="mixed_token" value="{!! $token !!}">
