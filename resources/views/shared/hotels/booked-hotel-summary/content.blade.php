{{-- @preserve-markup --}}
</p>
<p>{!! $hotel["breakfast"] ? "الإفطار مشمول" : "الإفطار غير مشمول" !!} · {!! $hotel["refundable"] ? "قابل 
    للإلغاء وفق سياسة الفندق" : "غير قابل للاسترداد" !!}
</p>
<p>{{ $hotel["property"]["address"] ?? "" }}
</p>
<p>الوصول {{ $s["date"] . " " . ($hotel["property"]["check_in_time"] ?? "") }} · المغادرة {{ $s["end"] . " 
    " . ($hotel["property"]["check_out_time"] ?? "") }}
</p>
