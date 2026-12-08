{{-- @preserve-markup --}}
</select>
</label>
<label>من تاريخ
    <input type="date" name="period_start" value="{{ $from }}" required>
</label>
<label>إلى تاريخ
    <input type="date" name="period_end" value="{{ $to }}" required>
</label>
<label>رصيد بداية الكشف
    <input type="number" step="0.01" name="opening_balance" required>
</label>
<label>رصيد نهاية الكشف
    <input type="number" step="0.01" name="closing_balance" required>
</label>
<button class="btn">إنشاء مسودة التسوية
</button>
</form>
<p 
    class="muted">بعد إنشاء المسودة سيظهر قسم رفع الكشف ومعاينته. الأرصدة كما تظهر في كشف البنك؛ الإيداع 
    موجب والسحب سالب.
</p>
</div>
