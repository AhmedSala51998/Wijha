{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>حركات كشف البنك ومطابقتها
            </h2>
            <p>يمكن مطابقة حركة كشف واحدة مع عدة أسطر أستاذ بشرط تساوي مجموع مبالغها. تاريخ القيد قد يختلف 
                بسبب وقت التسوية البنكية.
            </p>
        </div>
        <span 
            class="accounting-count">{!! $totals['matched_lines'] !!} / {!! $totals['statement_lines'] !!} 
            مطابقة
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>التاريخ
                    </th>
                    <th>الوصف / المرجع
                    </th>
                    <th>مبلغ الكشف
                    </th>
                    <th>المطابقة / الإجراء
                    </th>
                </tr>
            </thead>
            <tbody>
