{{-- @preserve-markup --}}
@php($isEnglish = request()->query('lang', $siteContextService->currentLanguage()) === 'en')
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>{{ $isEnglish ? 'Add new account' : 'إضافة حساب جديد' }} · {{ $isEnglish ? 'Level' : 'المستوى' }} {!! $level !!}
            </h2>
            <p>{{ $chosenParent
                ? ($isEnglish ? 'This account will be created under the selected parent. Its code and type will be inherited automatically.' : 'سيُنشأ الحساب تحت الحساب الأب المختار ويُشتق رمزه ونوعه تلقائيًا.')
                : ($isEnglish ? 'Add a main account and choose its type. Codes for child accounts will be generated from it.' : 'أضف حسابًا رئيسيًا؛ اختر نوعه، وسيُشتق رمز الحسابات التابعة منه.') }}
            </p>
        </div>
    </div>
    <form method="post" class="accounting-form accounting-chart-form" action="{{ route('admin.action.accounting_account', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_account">
        <input type="hidden" name="parent_id" value="{!! $parentId !!}">
        <label>{{ $isEnglish ? 'Parent account' : 'الحساب الأب' }}{{ $chosenParent ? ($isEnglish ? ' · selected from table filter' : ' · محدد من مرشح الجدول') : '' }}
            <input 
                value="{{ $chosenParent ? $chosenParent['code'] . ' · ' . ($isEnglish && !empty($chosenParent['name_en']) ? $chosenParent['name_en'] : $chosenParent['name_ar']) : ($isEnglish ? 'New main account · Level 1' : 'حساب رئيسي جديد · المستوى الأول') }}" readonly>
        </label>
        <label>{{ $isEnglish ? 'Account name' : 'اسم الحساب' }}
            <input name="name_ar" maxlength="120" required>
        </label>
        <label>الاسم بالإنجليزي
            <input name="name_en" lang="en" dir="ltr" maxlength="160">
        </label><label{!! $level > 1 ? ' hidden' : '' !!}>{{ $isEnglish ? 'Account type' : 'نوع الحساب' }}
        <select name="account_type">{!! $accountingTypeOptions() !!}
        </select>
    </label>
    <button class="btn">{{ $isEnglish ? 'Add account' : 'إضافة الحساب' }}
    </button>
</form>
</div>
