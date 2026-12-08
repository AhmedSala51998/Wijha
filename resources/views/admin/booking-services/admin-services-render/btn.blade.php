{{-- @preserve-markup --}}
<button class="btn">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Save settings' : 'حفظ الإعدادات' }}
</button>
</form>
<form class="box admin-service-card admin-service-currency" 
    method="post" action="{{ route('admin.action.service_currency', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm() !!}
    <h3>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Display currencies' : 'عملات العرض' }}
    </h3>
    <label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Code' : 'الكود' }}
        <input name="code" pattern="[A-Z]{3}" maxlength="3" required>
    </label>
    <label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Currency units per 1 SAR' : 'كم وحدة من العملة مقابل ريال واحد' }}
        <input name="rate" type="number" min="0.000001" step="0.000001" required>
    </label>
    <label>
        <input type="checkbox" name="active" checked>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Enabled' : 'مفعّلة' }}
    </label>
    <button class="btn">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Save currency' : 'حفظ العملة' }}
    </button>
    <p>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Rates are set by an administrator and are not live market rates. The settlement base is SAR.' : 'معدلات يحددها الأدمن؛ ليست تحديثًا مباشرًا لسوق العملات. أساس التسوية بالريال.' }}
    </p>
</form>
<form class="box admin-service-card admin-service-coupons" 
    method="post" action="{{ route('admin.action.service_promo', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm() !!}
    <h3>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Coupons' : 'الكوبونات' }}
    </h3>
    <label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Code' : 'كود' }}
        <input name="code" required>
    </label>
    <label>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Discount type' : 'نوع الخصم' }}
        <select name="discount_type">
            <option value="percent">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Percentage' : 'نسبة' }}
            </option>
            <option value="fixed">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Fixed amount (SAR)' : 'مبلغ بالريال' }}
            </option>
        </select>
    </label>
