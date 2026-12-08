{{-- @preserve-markup --}}
<form class="box form-grid" 
    method="post">{!! $bookingLifecycleService->formToken((int) ($edit["id"] ?? 0)) !!}
