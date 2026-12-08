{{-- @preserve-markup --}}
<div class="accounting-chart-context">
    <span>الحسابات المعروضة
    </span>
    <strong>{!! $chosenParent ? 'تحت ' . $chosenParent['code'] . ' · ' . 
        $siteContextService->h($chosenParent['name_ar']) : 'الحسابات الرئيسية' !!}
    </strong>
    <small>المستوى {!! $level !!} · {!! count($visible) !!} حساب
    </small>
</div>
<div class="accounting-table">
    <table class="accounting-chart-table">
        <thead>
            <tr>
                <th>رمز الحساب
                </th>
                <th>اسم الحساب
                </th>
                <th>مرتبط بالحساب الأب
                </th>
                <th>المستوى
                </th>
                <th>الطبيعة
                </th>
                <th>رصيد الفرع
                </th>
                <th>التصنيف
                </th>
                <th>التنقل
                </th>
            </tr>
        </thead>
        <tbody>
