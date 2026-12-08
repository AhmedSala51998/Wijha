{{-- @preserve-markup --}}
<option value="{{ $roleKey }}" {!! $staffRole === (string) $roleKey ? 'selected' : '' !!}>{{ $roleLabel }}
</option>
