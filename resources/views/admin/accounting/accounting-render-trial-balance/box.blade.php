{{-- @preserve-markup --}}
@once
<script src="/assets/admin-trial-balance-print.js?v=1" defer></script>
@endonce
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>ميزان المراجعة
            </h2>
            <p>
                @if (app()->getLocale() === 'en')
                    Opening balances before the selected period, movements from {{ $from }} to {{ $to }}, and closing balances through {{ $to }}. Prior balances remain carried forward; if there are no entries in the selected period, period movement is zero and the closing balance stays equal to the opening balance.
                @else
                    رصيد ما قبل الفترة، ثم الحركات من {{ $from }} إلى {{ $to }}، ثم الرصيد الختامي حتى {{ $to }}. الأرصدة السابقة تظل مُرحّلة؛ لذلك إذا لم توجد قيود في الفترة المختارة ستكون حركة الفترة صفرًا، وسيظل الرصيد الختامي مساويًا للافتتاحي.
                @endif
            </p>
        </div>
        <div class="accounting-trial-actions">
            <button class="btn secondary accounting-trial-print" type="button">
                {{ app()->getLocale() === 'en' ? 'Print / Save PDF' : 'طباعة / حفظ PDF' }}
            </button>
            <span class="accounting-count">{!! count($rows) !!} حساب
            </span>
        </div>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th rowspan="2">رمز الحساب
                    </th>
                    <th rowspan="2">اسم الحساب
                    </th>
                    <th rowspan="2">نوع الحساب
                    </th>
                    <th colspan="2">رصيد أول المدة · حتى {{ date('Y-m-d', strtotime($from . ' -1 day')) }}
                    </th>
                    <th colspan="2">حركة الفترة · {{ $from }} إلى {{ $to }}
                    </th>
                    <th colspan="2">رصيد آخر المدة · حتى {{ $to }}
                    </th>
                </tr>
                <tr>
                    <th>مدين
                    </th>
                    <th>دائن
                    </th>
                    <th>مدين
                    </th>
                    <th>دائن
                    </th>
                    <th>مدين
                    </th>
                    <th>دائن
                    </th>
                </tr>
            </thead>
            <tbody>
