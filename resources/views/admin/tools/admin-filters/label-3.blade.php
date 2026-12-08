{{-- @preserve-markup --}}
<label>نوع الخدمة
    <select name="kind">
        <option value="">كل الخدمات
        </option>
        <option value="flight" {!! ($input->query('kind') ?? '') === 'flight' ? 'selected' : '' !!}>الطيران
        </option>
        <option value="hotel" {!! ($input->query('kind') ?? '') === 'hotel' ? 'selected' : '' !!}>الفنادق
        </option>
    </select>
</label>
