@php
    $isReceipt = $voucher['voucher_type'] === 'receipt';
    $voucherTitle = $isEnglish
        ? ($isReceipt ? 'Receipt voucher' : 'Payment voucher')
        : ($isReceipt ? 'سند قبض' : 'سند صرف');
    $voucherBrandName = $isEnglish
        ? (trim((string) ($companySettings['seller_name_en'] ?? '')) ?: 'WIJHA')
        : (trim((string) ($companySettings['seller_name'] ?? '')) ?: 'وجهة');
    $companyAddressLine = trim((string) ($companySettings[$isEnglish ? 'seller_address_en' : 'seller_address'] ?? ''));
    $companyCityName = trim((string) ($companySettings[$isEnglish ? 'seller_city_en' : 'seller_city'] ?? ''));
    if ($isEnglish) {
        if ($companyAddressLine === '') {
            $companyAddressLine = trim((string) ($companySettings['seller_address'] ?? ''));
        }
        if ($companyCityName === '') {
            $companyCityName = trim((string) ($companySettings['seller_city'] ?? ''));
        }
        $locationTranslations = [
            'حي الملز' => 'Al Malaz District',
            'الملز' => 'Al Malaz',
            'الرياض' => 'Riyadh',
            'جدة' => 'Jeddah',
            'مكة المكرمة' => 'Makkah',
            'مكة' => 'Makkah',
            'المدينة المنورة' => 'Madinah',
            'الدمام' => 'Dammam',
            'الخبر' => 'Al Khobar',
            'الظهران' => 'Dhahran',
            'الطائف' => 'Taif',
            'أبها' => 'Abha',
            'تبوك' => 'Tabuk',
            'بريدة' => 'Buraydah',
            'ينبع' => 'Yanbu',
            'حائل' => 'Hail',
            'جازان' => 'Jazan',
        ];
        $companyAddressLine = trim(str_replace(array_keys($locationTranslations), array_values($locationTranslations), $companyAddressLine));
        $companyCityName = trim(str_replace(array_keys($locationTranslations), array_values($locationTranslations), $companyCityName));
    }
    $companyLocationLine = trim(implode(' · ', array_filter([$companyAddressLine, $companyCityName])));
    $money = $travelBookingService->money($voucher['amount']);
    $amountWords = $isEnglish
        ? number_format((float) $voucher['amount'], 2).' Saudi riyals only'
        : \App\Services\AccountingVoucherRegistry::amountInWords((float) $voucher['amount']);
    $paymentMethodLabels = [
        'cash' => ['Cash', 'نقدًا'],
        'bank_transfer' => ['Bank transfer', 'تحويل بنكي'],
        'cheque' => ['Cheque', 'شيك'],
        'card' => ['Card / network', 'شبكة'],
        'electronic' => ['Electronic payment', 'دفع إلكتروني'],
        'other' => ['Other', 'أخرى'],
        'unspecified' => ['Not specified', 'غير محددة'],
    ];
    $paymentMethod = \App\Services\AccountingVoucherRegistry::accountPaymentMethod([
        'code' => $voucher['cash_account_code'] ?? '',
        'name_ar' => $voucher['cash_account_name_ar'] ?? '',
        'name_en' => $voucher['cash_account_name_en'] ?? '',
    ], $voucher['payment_method'] ?? 'unspecified');
    $paymentMethodLabel = $paymentMethodLabels[$paymentMethod][$isEnglish ? 0 : 1]
        ?? ($isEnglish ? 'Not specified' : 'غير محددة');
    $counterName = $counterAccount
        ? ($isEnglish ? ($counterAccount['name_en'] ?: $counterAccount['name_ar']) : $counterAccount['name_ar'])
        : '—';
    $cashName = $voucher['cash_account_code']
        ? $voucher['cash_account_code'].' · '.($isEnglish
            ? ($voucher['cash_account_name_en'] ?: $voucher['cash_account_name_ar'])
            : $voucher['cash_account_name_ar'])
        : '—';
    $entryToken = \Illuminate\Support\Facades\Crypt::encryptString((string) $entry['id']);
@endphp
<section class="accounting-voucher-root" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
    <div class="voucher-detail-heading no-print">
        <h1>{{ $detailTitle }}</h1>
    </div>
    <div class="voucher-toolbar no-print" data-print-hide>
        <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', $backQuery) }}">{{ $returnLabel }}</a>
        <div class="voucher-toolbar-actions">
            <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', ['view' => 'journal', 'entry' => $entryToken]) }}">{{ $isEnglish ? 'Journal entry #'.$entry['id'] : 'القيد رقم #'.$entry['id'] }}</a>
            @if(!empty($invoiceSlug))
                <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', ['view' => 'invoices', 'invoice_slug' => $invoiceSlug]) }}">{{ $isEnglish ? 'Invoice '.$voucher['invoice_number'] : 'الفاتورة '.$voucher['invoice_number'] }}</a>
            @endif
            <button class="btn" type="button" onclick="printAccountingVoucher()">{{ $isEnglish ? 'Print / Save PDF' : 'طباعة / حفظ PDF' }}</button>
        </div>
    </div>
    <article class="voucher-paper">
        <header class="voucher-header">
            <div class="voucher-brand-block">
            <div class="voucher-brand">{{ $voucherBrandName }} <span>WIJHA</span></div>
                <h1>{{ $voucherTitle }}</h1>
                <p>{{ $isEnglish ? 'Official accounting document' : 'مستند محاسبي رسمي' }}</p>
            </div>
            <div class="voucher-head-data">
                <small>{{ $isEnglish ? 'Voucher reference' : 'الرقم المرجعي للسند' }}</small>
                <strong>{{ $voucher['reference_number'] }}</strong>
                <small>{{ $isEnglish ? 'Voucher date' : 'تاريخ السند' }} · {{ $voucher['voucher_date'] }}</small>
            </div>
        </header>

        <div class="voucher-company-meta">
            @if(trim((string) ($companySettings['seller_vat_number'] ?? '')) !== '')
                <span>{{ $isEnglish ? 'VAT number' : 'الرقم الضريبي' }}: <strong>{{ $companySettings['seller_vat_number'] }}</strong></span>
            @endif
            @if(trim((string) ($companySettings['commercial_registration'] ?? '')) !== '')
                <span>{{ $isEnglish ? 'Commercial registration' : 'السجل التجاري' }}: <strong>{{ $companySettings['commercial_registration'] }}</strong></span>
            @endif
            @if($companyLocationLine !== '')
                <span>{{ $companyLocationLine }}</span>
            @endif
        </div>

        <div class="voucher-info-grid">
            <section class="voucher-info-card voucher-amount-card">
                <small>{{ $isEnglish ? 'Amount' : 'المبلغ' }}</small>
                <strong>{{ $money }}</strong>
                <span>{{ $isEnglish ? 'Currency' : 'العملة' }}: {{ $voucher['currency_code'] }}</span>
            </section>
            <section class="voucher-info-card">
                <small>{{ $isReceipt ? ($isEnglish ? 'Received from' : 'استلمنا من') : ($isEnglish ? 'Paid to' : 'يصرف إلى') }}</small>
                <strong>{{ $voucher['party_name'] ?: '—' }}</strong>
            </section>
            <section class="voucher-info-card">
                <small>{{ $isEnglish ? 'Cash / bank account' : 'حساب الصندوق / البنك' }}</small>
                <strong>{{ $cashName }}</strong>
            </section>
            <section class="voucher-info-card">
                <small>{{ $isEnglish ? 'Payment method' : 'طريقة القبض / الصرف' }}</small>
                <strong>{{ $paymentMethodLabel }}</strong>
            </section>
            <section class="voucher-info-card">
                <small>{{ $isReceipt ? ($isEnglish ? 'Received from account' : 'الحساب المستلم منه') : ($isEnglish ? 'Counter account' : 'الحساب المقابل') }}</small>
                <strong>{{ $counterName }}</strong>
            </section>
            <section class="voucher-info-card voucher-description-card">
                <small>{{ $isEnglish ? 'Being / description' : 'وذلك عن / البيان' }}</small>
                <strong>{{ $isEnglish ? ($voucher['description_en'] ?: $voucher['description']) : $voucher['description'] }}</strong>
            </section>
            @if(trim((string) ($voucher['external_reference'] ?? '')) !== '')
                <section class="voucher-info-card">
                    <small>{{ $isEnglish ? 'External reference' : 'رقم المرجع / العقد' }}</small>
                    <strong>{{ $voucher['external_reference'] }}</strong>
                </section>
            @endif
            @if(!empty($voucher['invoice_id']))
                <section class="voucher-info-card">
                    <small>{{ $isEnglish ? 'Linked invoice' : 'الفاتورة المرتبطة' }}</small>
                    <strong>{{ $voucher['invoice_number'] ?: '—' }}</strong>
                </section>
            @endif
            <section class="voucher-info-card">
                <small>{{ $isEnglish ? 'Linked journal entry' : 'رقم القيد المرتبط' }}</small>
                <strong>#{{ (int) $entry['id'] }}</strong>
            </section>
        </div>

        <div class="voucher-amount-words">
            <span>{{ $isEnglish ? 'Amount in words' : 'المبلغ كتابة' }}</span>
            <strong>{{ $amountWords }}</strong>
        </div>

        <footer class="voucher-signatures">
            <section><strong>{{ $isEnglish ? 'Recipient' : 'المستلم' }}</strong><span>{{ $isEnglish ? 'Name and signature' : 'الاسم والتوقيع' }}</span><i></i></section>
            <section><strong>{{ $isEnglish ? 'Accountant' : 'المحاسب' }}</strong><span>{{ $isEnglish ? 'Name and signature' : 'الاسم والتوقيع' }}</span><i></i></section>
            <section><strong>{{ $isEnglish ? 'General manager' : 'المدير العام' }}</strong><span>{{ $isEnglish ? 'Name and signature' : 'الاسم والتوقيع' }}</span><i></i></section>
        </footer>
        @include('admin.accounting-post.accounting-render.attachment-list', ['attachments' => $attachments ?? [], 'isEnglish' => $isEnglish])
    </article>
</section>
<style id="accounting-voucher-style">
.accounting-voucher-root{--v-paper:#fff;--v-soft:#f3f8fa;--v-line:#d7e5eb;--v-ink:#173b50;--v-muted:#668293;--v-accent:#087591;color:var(--v-ink)}
[data-theme=dark] .accounting-voucher-root{--v-paper:#153747;--v-soft:#102b39;--v-line:#315365;--v-ink:#edf6fa;--v-muted:#a8c1cc;--v-accent:#63d1dc}
.accounting-voucher-root .voucher-detail-heading{display:block!important;margin:0 0 14px!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;color:var(--v-ink)!important}.accounting-voucher-root .voucher-detail-heading h1{margin:0;color:var(--v-ink)!important;font-size:clamp(22px,2vw,30px);font-weight:850;line-height:1.35}.voucher-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 16px}.voucher-toolbar-actions{display:flex;gap:8px;flex-wrap:wrap}
.voucher-paper{max-width:1120px;margin:auto;padding:32px;background:var(--v-paper);border:1px solid var(--v-line);border-radius:18px;box-shadow:0 12px 32px rgba(17,47,65,.07)}
.voucher-header{display:flex;justify-content:space-between;align-items:flex-start;gap:24px;padding:22px 24px;border:1px solid var(--v-line);border-bottom:4px solid var(--v-accent);border-radius:14px;background:var(--v-soft)}
.voucher-brand{font-size:17px;font-weight:900;color:var(--v-accent)}.voucher-brand span{font-size:12px;letter-spacing:.12em;margin-inline-start:7px}.voucher-brand-block h1{margin:10px 0 4px;font-size:28px;line-height:1.35;color:var(--v-ink)!important}.voucher-brand-block p{margin:0;color:var(--v-muted)}
html[data-theme] body.admin-page main#main-content .accounting-voucher-root .voucher-brand-block h1{color:var(--v-ink)!important}
.voucher-head-data{display:grid;gap:7px;text-align:end}.voucher-head-data small,.voucher-info-card small{color:var(--v-muted)}.voucher-head-data strong{font-size:22px;color:var(--v-accent);direction:ltr;unicode-bidi:isolate;display:inline-block}
.voucher-company-meta{display:flex;flex-wrap:wrap;gap:10px 24px;padding:14px 4px;border-bottom:1px solid var(--v-line);font-size:13px;color:var(--v-muted)}.voucher-company-meta strong{color:var(--v-ink)}
.voucher-transfer-explanation{margin:0;color:var(--v-muted);font-size:13px;line-height:1.55}
.voucher-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:20px 0}.voucher-info-card{display:grid;gap:7px;min-height:88px;padding:14px 16px;border:1px solid var(--v-line);border-radius:12px;background:var(--v-soft)}.voucher-info-card strong{overflow-wrap:anywhere}.voucher-amount-card{grid-row:span 2;align-content:center;background:color-mix(in srgb,var(--v-accent) 9%,var(--v-paper))}.voucher-amount-card strong{font-size:26px;color:var(--v-accent)}.voucher-amount-card span{font-size:12px;color:var(--v-muted)}.voucher-description-card{grid-column:1/-1;min-height:74px}
.voucher-amount-words{display:flex;justify-content:space-between;gap:14px;padding:15px 18px;border:1px dashed var(--v-line);border-radius:12px;color:var(--v-muted)}.voucher-amount-words strong{color:var(--v-ink)}
.accounting-voucher-root .voucher-signatures{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:32px;padding:0;background:transparent!important;color:var(--v-ink)!important}
.accounting-voucher-root .voucher-signatures section{display:grid;gap:8px;text-align:center;min-height:125px;padding:16px 12px;background:var(--v-soft)!important;border:1px solid var(--v-line);border-radius:12px;color:var(--v-ink)!important;box-shadow:none}
.accounting-voucher-root .voucher-signatures strong{color:var(--v-ink)!important}.voucher-signatures span{font-size:12px;color:var(--v-muted)}.voucher-signatures i{display:block;align-self:end;border-bottom:1px solid var(--v-muted);height:42px}
@media(max-width:700px){.voucher-toolbar,.voucher-header{flex-direction:column;align-items:stretch}.voucher-toolbar-actions{display:grid}.voucher-paper{padding:16px}.voucher-info-grid{grid-template-columns:1fr}.voucher-amount-card{grid-row:auto}.voucher-description-card{grid-column:auto}.accounting-voucher-root .voucher-signatures{grid-template-columns:1fr;gap:12px;margin-top:28px}}
@media print{
    @page{size:A4 portrait;margin:8mm}
    html,body{margin:0!important;padding:0!important;background:#fff!important;color:#172b3a!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    body.admin-page:has(.accounting-voucher-root) .admin-main>*{display:none!important}
    body.admin-page:has(.accounting-voucher-root) .admin-main>*:has(.accounting-voucher-root){display:block!important}
    .accounting-voucher-root{display:block!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important;color:#172b3a!important;font-size:12px!important;line-height:1.3!important}
    .voucher-detail-heading,.voucher-toolbar,.admin-topbar,.admin-mobile-menu-bar{display:none!important}
    .voucher-paper{width:100%!important;max-width:none!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important;background:#fff!important;color:#172b3a!important;break-inside:avoid!important;page-break-inside:avoid!important}
    .voucher-header{align-items:center!important;gap:12px!important;padding:9px 11px!important;border-radius:8px!important;border-bottom-width:3px!important;break-inside:avoid!important}
    .voucher-brand{font-size:15px!important}.voucher-brand span{font-size:10px!important}.voucher-brand-block h1{margin:4px 0 2px!important;font-size:22px!important;line-height:1.15!important}.voucher-brand-block p{font-size:11px!important}
    .voucher-head-data{gap:3px!important}.voucher-head-data small{font-size:10.5px!important}.voucher-head-data strong{font-size:18px!important}
    .voucher-company-meta{gap:4px 14px!important;padding:6px 3px!important;font-size:10.5px!important;line-height:1.25!important}
    .voucher-info-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:6px!important;padding:8px 0!important;break-inside:avoid!important;page-break-inside:avoid!important}
    .voucher-info-card{min-height:0!important;gap:4px!important;padding:7px 9px!important;border-radius:7px!important;break-inside:avoid!important;page-break-inside:avoid!important;font-size:12px!important}
    .voucher-info-card small,.voucher-amount-card span{font-size:10.5px!important}.voucher-info-card strong{font-size:12px!important;line-height:1.3!important}.voucher-transfer-explanation{font-size:10.5px!important;line-height:1.3!important}
    .voucher-amount-card{grid-row:auto!important;align-content:center!important}.voucher-amount-card strong{font-size:22px!important}.voucher-description-card{grid-column:1/-1!important;min-height:0!important;padding:10px 12px!important}.voucher-description-card strong{font-size:12.5px!important;line-height:1.45!important}
    .voucher-amount-words{align-items:center!important;gap:8px!important;padding:8px 10px!important;border-radius:7px!important;font-size:11.5px!important;break-inside:avoid!important;page-break-inside:avoid!important}.voucher-amount-words strong{font-size:11.5px!important}
    .accounting-voucher-root .voucher-signatures{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:7px!important;margin-top:9px!important;break-inside:avoid!important;page-break-inside:avoid!important}
    .accounting-voucher-root .voucher-signatures section{min-height:22mm!important;gap:4px!important;padding:6px 8px!important;border-radius:7px!important;break-inside:avoid!important;page-break-inside:avoid!important}
    .voucher-signatures strong{font-size:11.5px!important}.voucher-signatures span{font-size:10.5px!important}.voucher-signatures i{height:15px!important}
    .voucher-header,.voucher-info-card,.voucher-amount-words,.accounting-voucher-root .voucher-signatures section{background:#f4f7f8!important;color:#172b3a!important}
    .voucher-brand,.voucher-head-data strong{color:#087591!important}.voucher-brand-block h1,.voucher-info-card strong,.voucher-amount-words strong,.voucher-signatures strong{color:#172b3a!important}
    .voucher-company-meta,.voucher-head-data small,.voucher-info-card small,.voucher-amount-card span,.voucher-signatures span{color:#5f7885!important}
}
</style>
<script>
function printAccountingVoucher(){
    const root=document.querySelector('.accounting-voucher-root');
    const css=document.getElementById('accounting-voucher-style')?.textContent||'';
    if(!root)return;
    const copy=root.cloneNode(true);
    copy.querySelector('.voucher-toolbar')?.remove();
    const win=window.open('','_blank','width=980,height=760');
    if(!win){window.print();return;}
    win.document.open();
    win.document.write('<!doctype html><html lang="{{ $isEnglish ? 'en' : 'ar' }}" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $voucherTitle }} · {{ $voucher['reference_number'] }}</title><style>'+css+'html,body{margin:0!important;padding:0!important;background:#fff!important;color:#172b3a!important;font-family:Arial,Tahoma,sans-serif!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.accounting-voucher-root{display:block!important;padding:0!important}.voucher-paper{width:100%!important;max-width:none!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important;background:#fff!important;color:#172b3a!important}@page{size:A4 portrait;margin:8mm}</style></head><body class="admin-page"><main>'+copy.outerHTML+'</main></body></html>');
    win.document.close();
    win.focus();
    win.onafterprint=()=>win.close();
    setTimeout(()=>win.print(),300);
}
</script>
