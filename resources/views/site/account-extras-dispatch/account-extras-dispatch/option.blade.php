{{-- @preserve-markup --}}
<option 
    value="{{ $r["code"] }}" {!! ($input->session()->get('portal.currency') ?? "SAR") === $r["code"] ? "selected" : "" 
    !!}>{{ $r["label"] }}
</option>
