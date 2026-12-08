@php($en = app('App\\Services\\SiteContextService')->currentLanguage() === 'en')
<section class="shell section customer-tax-invoice-page" dir="{{ $en ? 'ltr' : 'rtl' }}">
    <article class="customer-tax-invoice customer-tax-invoice-not-found">
        <h1>{{ $en ? 'Invoice could not be verified' : 'تعذر التحقق من الفاتورة' }}</h1>
        <p>{{ $en ? 'The invoice link is invalid or no longer available.' : 'رابط الفاتورة غير صالح أو لم تعد الفاتورة متاحة.' }}</p>
    </article>
</section>
