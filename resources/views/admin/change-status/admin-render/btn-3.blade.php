{{-- @preserve-markup --}}
</select>
</label>
<label>حالة الحساب
    <select name="staff_active">
        <option value="">كل الحالات
        </option>
        <option value="1" {!! $staffState === "1" ? 'selected' : '' !!}>نشط
        </option>
        <option value="0" {!! $staffState === "0" ? 'selected' : '' !!}>معطل
        </option>
    </select>
</label>
<button class="btn">بحث
</button>
<a class="btn secondary" href="/admin/staff">إعادة ضبط
</a>
</form>
<div class="admin-staff-grid">
