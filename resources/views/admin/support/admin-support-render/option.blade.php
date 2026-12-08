{{-- @preserve-markup --}}
<option 
    value="{!! $state !!}"{!! $state === $t['status'] ? ' selected' : '' !!}>{!! $supportLabel($state) !!}
</option>
