{{-- @preserve-markup --}}
</select>
</label>
<label>حالة الإتاحة
    <select name="airline_enabled">
        <option value="">كل الشركات
        </option>
        <option value="1" {!! $state === "1" ? "selected" : "" !!}>متاحة للرحلات
        </option>
        <option value="0" {!! $state === "0" ? "selected" : "" !!}>غير متاحة للرحلات
        </option>
    </select>
</label>
<button class="btn">بحث
</button>
<a class="btn secondary admin-airline-reset" href="/admin/airlines">إعادة ضبط
</a>
</form>
<div class="admin-airline-grid">
