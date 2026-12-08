{{-- @preserve-markup --}}
<input class="reset-digit" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" 
    aria-label="{{ $tr('الرقم ', 'Digit ') }}{!! $digit !!}" {!! $digit === 1 ? 
    'autocomplete="one-time-code"' : 'autocomplete="off"' !!}>
