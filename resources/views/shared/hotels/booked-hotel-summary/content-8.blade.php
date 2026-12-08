{{-- @preserve-markup --}}
<p>الإلغاء المجاني حتى {{ (new \DateTimeImmutable($s["date"]))->modify("-" . (int) $d["cancel_days"] . " 
    days")->format("Y-m-d") }}
</p>
