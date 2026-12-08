{{-- @preserve-markup --}}
<label>{{ $label }}
    <input required name="fares[{{ $key }}][{!! $field !!}]" {!! $numeric ? 'type="number" min="0" 
        step="' . ($field === "extra" ? "0.01" : "1") . '"' : 'maxlength="180"' !!} value="{{ $value }}">
</label>
@if(! $numeric)
    <label>{{ $label }} بالإنجليزي
        <input name="fares[{{ $key }}][{{ $englishField }}]" value="{{ $englishValue }}" dir="ltr">
    </label>
@endif
