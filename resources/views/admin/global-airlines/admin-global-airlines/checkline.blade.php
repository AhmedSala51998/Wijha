{{-- @preserve-markup --}}
<label>لون الشعار
    <input type="color" name="color" value="{{ $edit["color"] ?? "#176581" }}">
</label>
<label class="checkline">
    <input type="checkbox" name="enabled" 
        value="1" {!! !$edit || $edit["enabled"] ? "checked" : "" !!}>متاحة لاختيار الرحلات
</label>
</div>
<button class="btn">حفظ شركة الطيران
</button>
</form>
</section>
<section class="box admin-airline-catalog">
    <div class="admin-airline-section-heading">
        <span class="admin-airline-section-icon catalog">{!! $adminToolsService->adminIcon('plane') !!}
        </span>
        <div>
            <h2>كتالوج شركات الطيران العالمي
            </h2>
            <p 
                class="muted">{{ $total }} شركة مطابقة · البيانات المرجعية تشمل شركات تاريخية؛ حالة المصدر 
                ليست تحققًا من التشغيل الحالي.
            </p>
        </div>
    </div>
    <form method="get" class="form-grid admin-airline-filter" action="/admin/airlines">
        <label>بحث بالاسم أو الرمز
            <input name="airline_q" value="{{ $query }}">
        </label>
        <label>الدولة
            <select name="airline_country">
                <option value="">كل الدول
                </option>
