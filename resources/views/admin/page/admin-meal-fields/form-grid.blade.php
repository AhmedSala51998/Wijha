{{-- @preserve-markup --}}
<div class="form-grid">
    <label>اسم الوجبة
        <input name="meals[{!! $i !!}][name]" maxlength="100" value="{{ $meal['name'] ?? '' }}">
    </label>
    <label>الاسم بالإنجليزية
        <input name="meals[{!! $i !!}][name_en]" maxlength="100" value="{{ $meal['name_en'] ?? '' }}">
    </label>
    <label>السعر بالريال
        <input name="meals[{!! $i !!}][price]" type="number" min="0" max="10000" step="0.01" 
            value="{{ $meal['price'] ?? 0 }}">
    </label>
    <label>مرحلة الرحلة
        <select name="meals[{!! $i !!}][segment]">
