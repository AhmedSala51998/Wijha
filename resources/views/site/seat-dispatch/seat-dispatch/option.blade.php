{{-- @preserve-markup --}}
<option {!! ($own[$s][$p] ?? "") === $code ? "selected" : "" !!} value="{{ $code }}">{{ $code }}
</option>
