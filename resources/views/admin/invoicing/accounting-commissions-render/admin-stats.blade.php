{{-- @preserve-markup --}}
<div class="admin-stats accounting-stats">
    <div class="box accounting-stat-card">
        <span class="accounting-stat-copy">
            <span>عمولات وجهة قبل VAT
            </span>
            <strong>{!! $travelBookingService->money($sumCommission) !!}
            </strong>
            <small>حسب فواتير الفترة
            </small>
        </span>
    </div>
    <div class="box accounting-stat-card">
        <span class="accounting-stat-copy">
            <span>VAT على العمولة
            </span>
            <strong>{!! $travelBookingService->money($sumVat) !!}
            </strong>
            <small>المحتسبة على حصة المنصة
            </small>
        </span>
    </div>
    <div class="box accounting-stat-card">
        <span class="accounting-stat-copy">
            <span>مستحقات الموردين
            </span>
            <strong>{!! $travelBookingService->money($sumSupplier) !!}
            </strong>
            <small>حسب الفواتير المرتبطة بالحجز
            </small>
        </span>
    </div>
</div>
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>سجل تقسيم عمولات الحجوزات
            </h2>
            <p>النسب المحفوظة هنا هي لقطة وقت إصدار الفاتورة، فلا تتغير الفواتير القديمة عند تعديل القواعد.
            </p>
        </div>
        <span class="accounting-count">{!! count($rows) !!} فاتورة
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>رقم الفاتورة
                    </th>
                    <th>التاريخ
                    </th>
                    <th>الخدمة
                    </th>
                    <th>المورد
                    </th>
                    <th>النسبة
                    </th>
                    <th>عمولة وجهة
                    </th>
                    <th>VAT
                    </th>
                    <th>مستحق المورد
                    </th>
                </tr>
            </thead>
            <tbody>
