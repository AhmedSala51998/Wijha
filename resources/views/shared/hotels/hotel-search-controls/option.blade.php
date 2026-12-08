{{-- @preserve-markup --}}
<option value="{!! $n !!}" {!! (int) ($input[$key] ?? $default) === $n ? "selected" : "" !!}>{!! $n !!}
</option>
