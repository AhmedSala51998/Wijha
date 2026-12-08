{{-- @preserve-markup --}}
</select>
</label>
<label>تاريخ السفر
    <input type="date" name="travel_date" required min="{!! date("Y-m-d") !!}">
</label>
<label>السعر الأساسي للبالغ
    <input type="number" name="price" min="0.01" step="0.01">
</label>
<label>سعة اليوم
    <input type="number" name="capacity" min="0" max="900">
</label>
<label class="checkline">
    <input type="checkbox" name="closed"> إغلاق الحجز في هذا اليوم
</label>
</div>
<button class="btn">حفظ
</button> 
<button class="btn secondary" name="remove" value="1">استعادة إعدادات الرحلة الأساسية
</button>
</form>
</div>
