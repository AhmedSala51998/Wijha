{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>{!! $heading !!}
            </h2>
            <p>حركة الحسابات حسب الفترة المحددة
            </p>
        </div>
        <span class="accounting-count">{!! $q->count() !!} حركة
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>التاريخ
                    </th>
                    <th>رقم المستند
                    </th>
                    <th>النوع
                    </th>
                    <th>البيان والطرف
                    </th>
                    <th>الحساب
                    </th>
                    <th>مركز التكلفة
                    </th>
                    <th>مدين
                    </th>
                    <th>دائن
                    </th>
                </tr>
            </thead>
            <tbody>
