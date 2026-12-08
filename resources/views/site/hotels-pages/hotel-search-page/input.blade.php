{{-- @preserve-markup --}}
@if(isset($input[$key]) && !is_array($input[$key]))
    <input type="hidden" name="{{ $key }}" value="{{ $input[$key] }}">
@endif()
