{{-- @preserve-markup --}}
@php($settingsEnglish = $siteContextService->currentLanguage() === 'en')
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>بيانات البائع والضريبة
            </h2>
            <p>تظهر هذه البيانات في الفاتورة المطبوعة وتُحفظ كلقطة عند إصدارها.
            </p>
        </div>
    </div>
    <form method="post" class="accounting-form accounting-settings-form" action="{{ route('admin.action.accounting_settings', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_settings">
        <label>الاسم القانوني للمنشأة
            <input name="seller_name" maxlength="190" value="{{ $s['seller_name'] }}" required>
        </label>
        <label>الرقم الضريبي للمنشأة
            <input name="seller_vat_number" inputmode="numeric" maxlength="15" 
                value="{{ $s['seller_vat_number'] }}" required>
        </label>
        <label>السجل التجاري
            <input name="commercial_registration" maxlength="30" 
                value="{{ $s['commercial_registration'] }}">
        </label>
        <label>العنوان الوطني
            <input name="seller_address" maxlength="250" value="{{ $s['seller_address'] }}">
        </label>
        <label>{{ $settingsEnglish ? 'National address (English)' : 'العنوان الوطني بالإنجليزية' }}
            <input name="seller_address_en" maxlength="250" value="{{ $s['seller_address_en'] ?? '' }}" dir="ltr" placeholder="{{ $settingsEnglish ? 'Example: Al Malaz District, Riyadh' : 'مثال: Al Malaz District, Riyadh' }}">
        </label>
        <label>المدينة
            <input name="seller_city" maxlength="100" value="{{ $s['seller_city'] }}">
        </label>
        <label>{{ $settingsEnglish ? 'City (English)' : 'المدينة بالإنجليزية' }}
            <input name="seller_city_en" maxlength="100" value="{{ $s['seller_city_en'] ?? '' }}" dir="ltr" placeholder="{{ $settingsEnglish ? 'Example: Riyadh' : 'مثال: Riyadh' }}">
        </label>
        <label>الدولة
            <input name="country" maxlength="100" value="{{ $s['country'] }}">
        </label>
        <label>نسبة VAT القياسية %
            <input type="number" name="standard_vat_rate" min="0" max="100" step="0.01" 
                value="{{ $s['standard_vat_rate'] }}" required>
        </label>
        <label>بادئة فواتير المبيعات
            <input name="invoice_prefix" maxlength="12" value="{{ $s['invoice_prefix'] }}" required>
        </label>
        <label>بادئة فواتير المشتريات
            <input name="purchase_prefix" maxlength="12" value="{{ $s['purchase_prefix'] }}" required>
        </label>
        <button class="btn">حفظ البيانات
        </button>
    </form>
</div>
<div class="box accounting-invoice-note">
    <strong>حالة التكامل
    </strong>
    <p>الفواتير والقيد الداخلي يعملان محليًا. لا يوجد توليد XML/QR معتمد أو إرسال أو تخليص/إبلاغ إلى منصة 
        الهيئة في هذه المرحلة.
    </p>
</div>
