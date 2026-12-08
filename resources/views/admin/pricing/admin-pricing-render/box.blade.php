{{-- @preserve-markup --}}
<div class="box">
    <h2>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Traveler pricing factors and fare classes' : 'معاملات أسعار المسافرين ودرجات السفر' }}
    </h2>
    <p>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Example: 0.75 for a child means 75% of the adult fare. The base price stays fixed unless you set another price in the flight calendar; there are no arbitrary daily increases.' : 'مثال: 0.75 للطفل تعني 75٪ من سعر البالغ. السعر الأساسي ثابت ما لم تحدد سعرًا آخر في تقويم الرحلات؛ لا توجد زيادة يومية عشوائية.' }}
    </p>
    <form method="post" action="{{ route('admin.action.pricing', request()->query()) }}">{!! $adminToolsService->adminTokenForm("pricing") !!}
        <input type="hidden" name="pricing_kind" value="rules">
        <div class="form-grid">
