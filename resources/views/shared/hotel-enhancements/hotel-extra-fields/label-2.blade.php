{{-- @preserve-markup --}}
<label>{{ $english ? ($kind === "property" ? "Tax calculation" : "Meal plan") : ($kind === "property" ? "احتساب الضريبة" : "خطة الوجبات") }}
    <select name="extra_{!! $name !!}">
