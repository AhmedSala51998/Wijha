{{-- @preserve-markup --}}
</select>
</label>
<label>تاريخ إعادة التقييم
    <input type="date" name="revaluation_date" value="{!! date('Y-m-d') !!}" required>
</label>
<label>سعر الإقفال · ريال لكل وحدة
    <input type="number" name="closing_rate" min="0.00000001" step="0.00000001" required>
</label>
<button class="btn">حساب وترحيل القيد
</button>
</form>
</div>
