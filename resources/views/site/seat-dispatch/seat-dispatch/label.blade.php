{{-- @preserve-markup --}}
<label>{{ $people[$p] ?? "Passenger " . ($p + 1) }}
    <select name="seats[{!! $i !!}][{!! $s !!}][{!! $p !!}]" required>
        <option value="">{!! $bookingLifecycleService->text('travel.choose_seat') !!}
        </option>
