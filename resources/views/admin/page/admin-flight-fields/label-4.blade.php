{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input maxlength="180" name="fares[{!! $key !!}][{!! $field !!}]" value="{{ $fare[$field] }}">
</label>
<label>{{ $label }} بالإنجليزي
    <input maxlength="250" dir="ltr" name="fares[{{ $key }}][{{ $field }}_en]" value="{{ $fare[$field.'_en'] ?? '' }}">
</label>
