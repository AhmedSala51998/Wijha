{{-- @preserve-markup --}}
@php($english = $language === 'en')
@php($labels = $english ? [
    'eyebrow' => 'Payments',
    'title' => 'Payment methods',
    'lead' => 'Manage the demo payment options shown at checkout.',
    'demo' => 'Demo mode',
    'demo_note' => 'These options do not charge customers or issue real installments.',
    'active' => 'Enabled',
    'inactive' => 'Disabled',
    'save' => 'Save changes',
    'delete' => 'Delete',
    'add' => 'Add a payment method',
    'code' => 'Method code (Latin letters)',
    'name_ar' => 'Name in Arabic',
    'name_en' => 'Name in English',
    'hint_ar' => 'Description in Arabic',
    'hint_en' => 'Description in English',
    'add_button' => 'Add method',
    'usage' => 'A method already used by a booking can be disabled, but not deleted.',
] : [
    'eyebrow' => 'المدفوعات',
    'title' => 'طرق الدفع',
    'lead' => 'إدارة خيارات الدفع التجريبية التي تظهر في صفحة إتمام الطلب.',
    'demo' => 'وضع تجريبي',
    'demo_note' => 'هذه الخيارات لا تخصم مبالغ ولا تنفذ تقسيطًا حقيقيًا.',
    'active' => 'مفعّلة',
    'inactive' => 'معطّلة',
    'save' => 'حفظ التغييرات',
    'delete' => 'حذف',
    'add' => 'إضافة طريقة دفع',
    'code' => 'رمز الطريقة (أحرف لاتينية)',
    'name_ar' => 'الاسم بالعربية',
    'name_en' => 'الاسم بالإنجليزية',
    'hint_ar' => 'الوصف بالعربية',
    'hint_en' => 'الوصف بالإنجليزية',
    'add_button' => 'إضافة الطريقة',
    'usage' => 'يمكن تعطيل الطريقة المستخدمة في حجز سابق، لكن لا يمكن حذفها.',
])
<section class="admin-payment-methods" dir="{{ $english ? 'ltr' : 'rtl' }}">
    <div class="admin-payment-notice" role="note">
        <span class="admin-payment-notice-icon" aria-hidden="true">i</span>
        <span>{{ $labels['demo_note'] }} {{ $labels['usage'] }}</span>
    </div>
    @foreach($methods as $method)
        <article class="admin-payment-card">
            <form method="post" action="{{ $siteContextService->url('/admin/actions/payment-method', ['lang' => $language]) }}" class="admin-payment-edit">
                {!! $adminToolsService->adminTokenForm('payment_method') !!}
                <input type="hidden" name="operation" value="update">
                <input type="hidden" name="code" value="{{ $method['code'] }}">
                <div class="admin-payment-card-head">
                    <div class="admin-payment-brand-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($method['name_en'], 0, 1)) }}</div>
                    <div class="admin-payment-code"><strong>{{ $method['name_' . ($english ? 'en' : 'ar')] }}</strong><small>{{ $method['code'] }}</small></div>
                    <label class="admin-payment-toggle">
                        <input type="checkbox" name="enabled" value="1" @checked(!empty($method['enabled'])) @disabled(!$canUpdate)>
                        <span>{{ !empty($method['enabled']) ? $labels['active'] : $labels['inactive'] }}</span>
                    </label>
                </div>
                <div class="admin-payment-fields">
                    <label>{{ $labels['name_ar'] }}<input name="name_ar" maxlength="80" required value="{{ $method['name_ar'] }}" @disabled(!$canUpdate)></label>
                    <label>{{ $labels['name_en'] }}<input name="name_en" maxlength="80" required value="{{ $method['name_en'] }}" dir="ltr" @disabled(!$canUpdate)></label>
                    <label>{{ $labels['hint_ar'] }}<input name="hint_ar" maxlength="160" value="{{ $method['hint_ar'] ?? '' }}" @disabled(!$canUpdate)></label>
                    <label>{{ $labels['hint_en'] }}<input name="hint_en" maxlength="160" value="{{ $method['hint_en'] ?? '' }}" dir="ltr" @disabled(!$canUpdate)></label>
                </div>
                <div class="admin-payment-actions">
                    @if($canUpdate)
                        <button class="btn" type="submit">{{ $labels['save'] }}</button>
                    @endif
                </div>
            </form>
            @if($canDelete)
            <form method="post" action="{{ $siteContextService->url('/admin/actions/payment-method', ['lang' => $language]) }}" class="admin-payment-delete" data-confirm="{{ $english ? 'Delete this payment method?' : 'هل تريد حذف طريقة الدفع؟' }}">
                {!! $adminToolsService->adminTokenForm('payment_method') !!}
                <input type="hidden" name="operation" value="remove">
                <input type="hidden" name="code" value="{{ $method['code'] }}">
                <button class="btn btn-secondary" type="submit">{{ $labels['delete'] }}</button>
            </form>
            @endif
        </article>
    @endforeach
    @if($canCreate)
    <article class="admin-payment-card admin-payment-add-card">
        <h2>{{ $labels['add'] }}</h2>
        <form method="post" action="{{ $siteContextService->url('/admin/actions/payment-method', ['lang' => $language]) }}">
            {!! $adminToolsService->adminTokenForm('payment_method') !!}
            <input type="hidden" name="operation" value="add">
            <div class="admin-payment-fields">
                <label>{{ $labels['code'] }}<input name="code" pattern="[a-z][a-z0-9_-]{1,15}" maxlength="16" required dir="ltr" placeholder="provider_name"></label>
                <label>{{ $labels['name_ar'] }}<input name="name_ar" maxlength="80" required></label>
                <label>{{ $labels['name_en'] }}<input name="name_en" maxlength="80" required dir="ltr"></label>
                <label>{{ $labels['hint_ar'] }}<input name="hint_ar" maxlength="160"></label>
                <label>{{ $labels['hint_en'] }}<input name="hint_en" maxlength="160" dir="ltr"></label>
                <label class="admin-payment-toggle"><input type="checkbox" name="enabled" value="1" checked><span>{{ $labels['active'] }}</span></label>
            </div>
            <div class="admin-payment-actions"><button class="btn" type="submit">{{ $labels['add_button'] }}</button></div>
        </form>
    </article>
    @endif
</section>
