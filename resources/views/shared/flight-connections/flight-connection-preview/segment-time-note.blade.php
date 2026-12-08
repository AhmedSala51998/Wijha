{{-- @preserve-markup --}}
@include('shared.flight-connections.flight-connection-preview.html', ['sections' => $bodySections])
</div>
<small 
    class="segment-time-note">{!! $en ? "Times are local to each airport." : "الأوقات بالتوقيت المحلي لكل 
    مطار." !!}
</small>
</div>
