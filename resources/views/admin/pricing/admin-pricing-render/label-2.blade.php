{{-- @preserve-markup --}}
<label>{{ $label }}
    <input type="number" required name="{!! $key !!}" min="{!! $key === "bag_weight" ? 1 : 0 !!}" 
        step="{!! in_array($key, ["bag_price", "kg_price"]) ? "0.01" : "1" !!}" value="{{ $r[$key] }}">
</label>
