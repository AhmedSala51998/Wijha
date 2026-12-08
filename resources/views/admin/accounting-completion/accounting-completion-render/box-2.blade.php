{{-- @preserve-markup --}}
<div class="box">
    <h2>مطابقة الأرصدة الافتتاحية للعملاء والموردين
    </h2>
    <p>استخدمها لنقل الرصيد القائم من حجوزات أو سجلات قديمة بلا فاتورة إلى دفتر الأستاذ. يثبت الرصيد مقابل 
        الأرصدة المرحلة ولا ينشئ فاتورة ضريبية جديدة. أدخل الرصيد المستحق فقط.
    </p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_opening_balance', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_completion_opening_balance">
        <input type="hidden" name="return_view" value="completion">
        <label>نوع الطرف
            <select name="party_type">
                <option value="customer">عميل
                </option>
                <option value="supplier">مورد
                </option>
            </select>
        </label>
        <label>اسم العميل / المورد
            <input name="party_name" maxlength="190" required>
        </label>
        <label>تاريخ الرصيد
            <input type="date" name="opening_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label>الرصيد المستحق بالريال
            <input type="number" name="amount" min="0.01" step="0.01" required>
        </label>
        <label>رقم حجز قديم بلا فاتورة · اختياري
            <input type="number" name="booking_id" min="1">
        </label>
        <label>بيان مختصر
            <input name="description" maxlength="250" required>
        </label>
        <button class="btn">إثبات وربط الرصيد
        </button>
    </form>
    <p 
        class="muted">عند إدخال رقم حجز، يجب أن يكون بلا فاتورة أو رصيد افتتاحي سابق وأن يساوي الرصيد قيمة 
        الحجز بالكامل؛ للحالات الجزئية اترك الرقم فارغًا واكتب مبلغ الرصيد الفعلي.
    </p>
</div>
