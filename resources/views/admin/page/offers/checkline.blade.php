{{-- @preserve-markup --}}
<label class="checkline">
    <input type="checkbox" name="active" value="1" {!! $edit['active'] ?? 1 ? 'checked' : '' !!}> منشور
</label>
</div>
<button class="btn">حفظ العرض
</button>
</form>
<script>(()=>{const 
    select=document.getElementById('aircraft-size'),form=select.closest('form'),
    kind=document.getElementById('offer-kind'),
    destination=document.getElementById('offer-destination-label');function syncKind(){const 
    flight=kind.value==='flight';form.querySelectorAll('[data-flight]').forEach(label=>{
    label.hidden=!flight;label.querySelectorAll('input,select').forEach(field=>{field.disabled=!flight;});}
    );form.querySelector('[name="city_from"]').required=flight;
    form.querySelector('[name="seat_capacity"]').required=flight;destination.textContent=flight?@json(app()->getLocale() === 'en' ? 'Arrival city' : 'مدينة الوصول'):@json(app()->getLocale() === 'en' ? 'Hotel city' : 'مدينة الفندق');}kind.addEventListener('change',syncKind);syncKind();select.addEventListener('change',()=>{
    if(!select.value)return;const names={90:@json(app()->getLocale() === 'en' ? 'Small aircraft (demo)' : 'طائرة صغيرة (تجريبية)'),180:@json(app()->getLocale() === 'en' ? 'Medium aircraft (demo)' : 'طائرة متوسطة (تجريبية)'),300:@json(app()->getLocale() === 'en' ? 'Large aircraft (demo)' : 'طائرة كبيرة (تجريبية)')};form.querySelector('[name="seat_capacity"]').value=select.value;
    form.querySelector('[name="aircraft_label"]').value=names[select.value];});})();
</script>
</div>
<aside class="box">
    <h2>العروض الحالية
    </h2>{!! $adminToolsService->adminFilters("offers") !!}
    <div class="admin-list">
