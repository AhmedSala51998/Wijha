{{-- @preserve-markup --}}
<option 
    value="{!! $status !!}" {!! $b["status"] === $status ? "selected" : "" !!}>{{ $adminStatus($status) }}
</option>
