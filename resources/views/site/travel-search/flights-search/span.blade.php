{{-- @preserve-markup --}}
<span 
    class="{!! $n === $step ? 'flight-step-active' : '' !!}">{!! $n < $step ? '✓ ' : '' !!}الرحلة {!! $n + 
    1 !!}: {{ $r['from'] . ' ← ' . $r['to'] . ' · ' . $r['date'] }}
</span>
