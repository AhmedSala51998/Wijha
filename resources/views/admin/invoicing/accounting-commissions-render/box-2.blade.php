{{-- @preserve-markup --}}
</div>
</div>
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>نسبة مخصصة لمورد
            </h2>
            <p>أضف اسم شركة الطيران أو الفندق كما سيُكتب عند إصدار الفاتورة؛ عند عدم وجود نسبة مخصصة 
                تُستخدم النسبة الافتراضية لنوع الخدمة.
            </p>
        </div>
    </div>
    <form method="post" class="accounting-form accounting-commission-rule" action="{{ route('admin.action.accounting_commission_rule', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_commission_rule">
        <label>نوع الخدمة
            <select name="service_kind">
                <option value="flight">الطيران
                </option>
                <option value="hotel">الفنادق
                </option>
            </select>
        </label>
        <label>اسم المورد
            <input name="supplier_name" maxlength="190" required placeholder="اسم شركة الطيران أو الفندق">
        </label>
        <label>عمولة وجهة %
            <input type="number" name="commission_percent" min="0.01" max="99.99" step="0.01" required>
        </label>
        <label class="checkbox-label">
            <input type="checkbox" name="active" checked> تفعيل النسبة
        </label>
        <button class="btn">حفظ النسبة
        </button>
    </form>
</div>
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>قواعد الموردين
            </h2>
            <p>عدّل نوع الخدمة أو اسم المورد أو النسبة مباشرة في صفه، ثم اضغط «حفظ التعديل». تعطيل القاعدة يحول استخدام المورد إلى النسبة الافتراضية.
            </p>
        </div>
        <span class="accounting-count">{!! count($rules) !!} قاعدة
        </span>
    </div>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>نوع الخدمة
                    </th>
                    <th>المورد
                    </th>
                    <th>عمولة وجهة
                    </th>
                    <th>الحالة
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                @if(!$rules)
                    <tr>
                        <td colspan="5">لا توجد قواعد بعد؛ أضف النسبة الافتراضية أو نسبة مورد.</td>
                    </tr>
                @endif()
                @foreach($rules as $rule)
                    @include('admin.invoicing.accounting-commissions-render.accounting-inline-form', [
                        'rule' => $rule,
                        'siteContextService' => $siteContextService,
                    ])
                @endforeach()
            </tbody>
        </table>
    </div>
</div>
