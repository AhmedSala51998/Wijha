{{-- @preserve-markup --}}
<option value="{!! $j !!}" {!! ($meal['segment'] ?? 0) === $j ? 'selected' : '' !!}>{!! $j + 1 !!}
</option>
