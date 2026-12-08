{{-- @preserve-markup --}}
<label>{{ $bookingLifecycleService->text('travel.guest') }}{!! $i + 1 !!} · {{ 
    $bookingLifecycleService->serviceText($i < $stay["adults"] ? "بالغ" : "طفل", $i < $stay["adults"] ? 
    "Adult" : "Child") }}
    <input name="passenger_name[]" maxlength="150" required>
</label>
