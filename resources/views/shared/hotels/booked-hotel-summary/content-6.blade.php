{{-- @preserve-markup --}}
<p>{{ $siteContextService->currentLanguage() === "en" ? $d["beds_en"] ?? $d["beds"] : $d["beds"] }}
</p>
