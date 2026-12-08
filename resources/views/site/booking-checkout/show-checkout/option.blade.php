{{-- @preserve-markup --}}
<option 
    value="{!! $n !!}" {!! $n == ($o['kind'] === 'flight' ? $selectedGuests : $old['guests'] ?? 
    $selectedGuests) ? 'selected' : '' !!}>{!! $n !!}
</option>
