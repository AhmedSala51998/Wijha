{{-- @preserve-markup --}}
@include('shared.flight-connections.flight-segments-html.html', ['sections' => $bodySections])
</div>
<p 
    class="muted segment-time-note">{!! $en ? "Times are local to each airport." : "الأوقات بالتوقيت المحلي 
    لكل مطار." !!}
</p>
