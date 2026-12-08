{{-- @preserve-markup --}}
<label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'From' : 'من' }}
    <input type="date" name="starts_at" required>
</label>
<label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'To' : 'إلى' }}
    <input type="date" name="ends_at" required>
</label>
<label>
    <input type="checkbox" name="active" checked>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Enabled' : 'مفعّل' }}
</label>
<button class="btn">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Save coupon' : 'حفظ' }}
</button>
</form>
