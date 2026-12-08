{{-- @preserve-markup --}}
</tbody>
</table>
</div>
</div>
</div>
<div class="box">
    <h2>عكس القيد
    </h2>
    <p>ينشئ قيدًا جديدًا بعكس المدين والدائن ويحتفظ بالقيد الأصلي وسجل العكس.
    </p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_control_reverse', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_reverse">
        <input type="hidden" name="return_view" value="controls">
        <label>رقم القيد الأصلي
            <input type="number" min="1" name="entry_id" required>
        </label>
        <label>تاريخ العكس
            <input type="date" name="reversal_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label class="accounting-wide">سبب العكس
            <input name="reason" maxlength="250" required>
        </label>
        <button class="btn">إنشاء قيد عكسي
        </button>
    </form>
</div>
