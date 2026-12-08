{{-- @preserve-markup --}}
<option {!! $country === $row["country"] ? "selected" : "" !!} 
    value="{{ $row["country"] }}">{{ $row["country"] }}
</option>
