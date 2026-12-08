{{-- @preserve-markup --}}
<option value="{!! $v !!}" {!! ($input->query("status") ?? "") === $v ? "selected" : "" !!}>{!! $t !!}
</option>
