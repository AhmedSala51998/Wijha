{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>سجل الفواتير
            </h2>
            <p>فواتير المبيعات والمشتريات المرحلة
            </p>
        </div>
        <span class="accounting-count">{!! $q->count() !!} فاتورة
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>رقم الفاتورة
                    </th>
                    <th>النوع
                    </th>
                    <th>التاريخ
                    </th>
                    <th>الطرف
                    </th>
                    <th>شركة الطيران / الفندق
                    </th>
                    <th>قبل الضريبة
                    </th>
                    <th>VAT
                    </th>
                    <th>الإجمالي
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
