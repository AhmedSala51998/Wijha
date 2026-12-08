{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>حجوزات مدفوعة تنتظر الفاتورة المحاسبية
            </h2>
            <p>لا تظهر إلا الحجوزات المدفوعة. اختر الحجز لإصدار فاتورته وفصل عمولة وجهة عن مستحق شركة الطيران أو الفندق.
            </p>
        </div>
        <span class="accounting-count">{!! $queue->count() !!} حجز
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>المرجع
                    </th>
                    <th>نوع الحجز
                    </th>
                    <th>المسافر
                    </th>
                    <th>الوجهة / الفندق
                    </th>
                    <th>شركة الطيران / الفندق
                    </th>
                    <th>الإجمالي
                    </th>
                    <th>الحالة
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
