{{-- @preserve-markup --}}
@php($en = ($language ?? 'ar') === 'en')
<section class="shell section customer-tax-invoice-page" dir="{{ $en ? 'ltr' : 'rtl' }}">
    <div class="customer-tax-print-toolbar">
        <button class="btn" type="button" onclick="window.print()">{{ $en ? 'Print / Save as PDF' : 'طباعة / حفظ كملف PDF' }}</button>
    </div>
    @include('site.customer-invoice.document', ['invoice' => $invoice, 'qrUrl' => $qrUrl, 'language' => $language])
</section>
