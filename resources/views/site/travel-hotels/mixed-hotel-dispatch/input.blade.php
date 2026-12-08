{{-- @preserve-markup --}}
<input type="hidden" name="{{ $key }}{!! is_array($value) ? "[]" : "" !!}" value="{{ $v }}">
