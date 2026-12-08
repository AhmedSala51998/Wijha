{{-- @preserve-markup --}}
</select>
</label>
<label>{{ $english ? 'Night date' : 'تاريخ الليلة' }}
    <input type="date" name="stay_date" required min="{!! date("Y-m-d") !!}">
</label>
<label>{{ $english ? 'Nightly price (blank = default)' : 'سعر الليلة (فارغ = أساسي)' }}
    <input type="number" name="price" min="0.01" step="0.01">
</label>
<label>{{ $english ? 'Inventory (blank = default)' : 'المخزون (فارغ = أساسي)' }}
    <input type="number" name="inventory" min="0" max="1000">
</label>
<label class="checkline">
    <input type="checkbox" name="closed">{{ $english ? 'Close bookings for this night' : 'إغلاق الحجز لهذه الليلة' }}
</label>
</div>
<button class="btn">{{ $english ? 'Save date' : 'حفظ اليوم' }}
</button> 
<button class="btn secondary" name="remove" value="1">{{ $english ? 'Restore default' : 'استعادة الأساسي' }}
</button>
</form>
</div>
