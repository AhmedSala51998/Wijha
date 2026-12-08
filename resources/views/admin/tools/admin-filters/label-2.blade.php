{{-- @preserve-markup --}}
<label>{!! $t !!}
    <input type="date" name="{!! $v !!}" value="{{ $input->query($v) ?? "" }}">
</label>
