{{-- @preserve-markup --}}
<button type="button" class="seat-cell {!! isset($taken[$s][$code]) ? "occupied" : "" !!}" 
    data-seat-code="{{ $code }}" {!! isset($taken[$s][$code]) ? "disabled" : "" !!}>{{ $code }}
</button>
