{{-- @preserve-markup --}}
<label>المسافر {!! $i + 1 !!} · {!! $label !!}
    <select name="extra_baggage[{!! $n !!}][{!! $i !!}][{!! $field !!}]" data-baggage-rate="{{ $rate }}">
