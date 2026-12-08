{{-- @preserve-markup --}}
<option value="{!! $qty !!}" {!! ($selected[$i][$field] ?? 0) === $qty ? "selected" : "" !!}>{!! $qty !!}
</option>
