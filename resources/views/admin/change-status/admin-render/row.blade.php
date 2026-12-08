{{-- @preserve-markup --}}
<div class="row">
    <span>{{ $r["title"] . " · " . $r["travel_date"] }}
    </span>
    <span>{{ $r["closed"] ? "مغلق" : "متاح" }} · السعر {{ $r["price"] ?? "أساسي" }} · السعة {{ 
        $r["capacity"] ?? "أساسية" }}
    </span>
</div>
