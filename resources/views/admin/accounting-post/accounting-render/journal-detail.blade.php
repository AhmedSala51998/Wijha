@inject('catalog', 'App\\Services\\CatalogTranslations')
@php
$sourceLabels = [
    'booking' => ['Booking collection', 'تحصيل حجز'],
    'receipt' => ['Receipt voucher', 'سند قبض'],
    'payment' => ['Payment voucher', 'سند صرف'],
    'expense' => ['Expense', 'سند مصروف'],
    'manual' => ['Manual journal', 'قيد يدوي'],
    'invoice_sale' => ['Sales invoice', 'فاتورة مبيعات'],
    'invoice_purchase' => ['Purchase invoice', 'فاتورة مشتريات'],
    'asset_purchase_invoice' => ['Asset purchase invoice', 'فاتورة شراء أصل'],
    'settlement' => ['Invoice settlement', 'تسوية فاتورة'],
    'reversal' => ['Reversal', 'قيد عكسي'],
    'invoice_credit' => ['Credit note', 'إشعار دائن'],
    'invoice_debit' => ['Debit note', 'إشعار مدين'],
    'fx_revaluation' => ['Currency revaluation', 'إعادة تقييم عملة'],
    'asset_depreciation' => ['Asset depreciation', 'إهلاك أصل'],
    'payroll' => ['Payroll', 'استحقاق رواتب'],
];
@endphp
@php($balanced = abs($entryTotals['debit'] - $entryTotals['credit']) < 0.01)
<section class="journal-detail-root" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
    <div class="journal-detail-toolbar no-print" data-print-hide>
        <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', $backQuery) }}">{{ $returnLabel }}</a>
        @if(!empty($invoiceSlug) && !empty($linkedInvoiceId))
            <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', ['view' => 'invoices', 'invoice_slug' => $invoiceSlug]) }}">{{ $isEnglish ? 'Open linked invoice' : 'فتح الفاتورة المرتبطة' }}</a>
        @endif
        <button class="btn" type="button" onclick="window.print()">{{ $isEnglish ? 'Print / Save PDF' : 'طباعة / حفظ PDF' }}</button>
    </div>
    <article class="journal-paper">
        <header class="journal-paper-header">
            <div>
                <div class="journal-brand">{{ $isEnglish ? 'WIJHA · وجهة' : 'وجهة · WIJHA' }}</div>
                <h1>{{ $detailTitle }}</h1>
                <span class="journal-entry-kind">{{ $sourceLabels[$entry['source_type']][$isEnglish ? 0 : 1] ?? ($isEnglish ? 'Entry' : 'قيد') }}</span>
            </div>
            <div class="journal-entry-number">
                <small>{{ $isEnglish ? 'Entry number' : 'رقم القيد' }}</small>
                <strong>#{{ (int) $entry['id'] }}</strong>
                <small>{{ $isEnglish ? 'Date' : 'التاريخ' }} · {{ $entry['entry_date'] }}</small>
            </div>
        </header>
        <div class="journal-entry-meta">
            <section><small>{{ $isEnglish ? 'Description' : 'البيان' }}</small><strong>{{ $isEnglish ? ($entry['description_en'] ?: $entry['description']) : $entry['description'] }}</strong></section>
            <section><small>{{ $isEnglish ? 'Party' : 'الطرف' }}</small><strong>{{ trim((string) ($entry['supplier'] ?? '')) !== '' ? $entry['supplier'] : '—' }}</strong></section>
            <section><small>{{ $isEnglish ? 'Created by' : 'أنشأه' }}</small><strong>{{ $entry['created_by'] ?: '—' }}</strong></section>
            <section><small>{{ $isEnglish ? 'Currency' : 'العملة' }}</small><strong>{{ $entry['currency_code'] ?? 'SAR' }}</strong></section>
        </div>
        <div class="accounting-table journal-detail-lines">
            <table>
                <thead><tr>
                    <th>{{ $isEnglish ? 'Account' : 'الحساب' }}</th>
                    <th>{{ $isEnglish ? 'Line description' : 'بيان الحركة' }}</th>
                    <th>{{ $isEnglish ? 'Cost center' : 'مركز التكلفة' }}</th>
                    <th>{{ $isEnglish ? 'Debit' : 'مدين' }}</th>
                    <th>{{ $isEnglish ? 'Credit' : 'دائن' }}</th>
                </tr></thead>
                <tbody>
                    @foreach($entryLines as $line)
                        <tr>
                            <td>{{ $line['code'] }} · {{ $catalog->label($line) }}</td>
                            <td>{{ in_array($entry['source_type'] ?? '', ['booking', 'settlement'], true)
                                && trim((string) ($line['line_description'] ?? '')) === trim((string) ($entry['description'] ?? ''))
                                ? '—'
                                : ($isEnglish
                                    ? (($line['line_description_en'] ?? '') ?: ($entry['description_en'] ?: $entry['description']))
                                    : ($line['line_description'] ?: $entry['description'])) }}</td>
                            <td>{{ !empty($line['cost_center_code']) ? $line['cost_center_code'] . ' · ' . $line['cost_center_name'] : '—' }}</td>
                            <td>{{ (float) $line['debit'] > 0 ? $travelBookingService->money($line['debit']) : '—' }}</td>
                            <td>{{ (float) $line['credit'] > 0 ? $travelBookingService->money($line['credit']) : '—' }}</td>
                        </tr>
                    @endforeach
                    <tr class="journal-total-row">
                        <th colspan="3">{{ $isEnglish ? 'Totals' : 'الإجمالي' }}</th>
                        <th>{{ $travelBookingService->money($entryTotals['debit']) }}</th>
                        <th>{{ $travelBookingService->money($entryTotals['credit']) }}</th>
                    </tr>
                </tbody>
            </table>
        </div>
        <footer class="journal-balance {{ $balanced ? 'is-balanced' : 'is-unbalanced' }}">
            {{ $balanced ? ($isEnglish ? 'Entry is balanced' : 'القيد متوازن') : ($isEnglish ? 'Debit and credit totals do not match' : 'إجمالي المدين والدائن غير متطابق') }}
        </footer>
        @include('admin.accounting-post.accounting-render.attachment-list', ['attachments' => $attachments ?? [], 'isEnglish' => $isEnglish])
    </article>
</section>
<style>
.journal-detail-root { --jd-surface:#fff; --jd-soft:#f5f8f9; --jd-border:#dce7eb; --jd-text:#173b50; --jd-muted:#66808e; --jd-accent:#0d6681; color:var(--jd-text); }
[data-theme=dark] .journal-detail-root { --jd-surface:#153747; --jd-soft:#102b39; --jd-border:#315365; --jd-text:#edf6fa; --jd-muted:#a8c1cc; --jd-accent:#ffc05d; }
.journal-detail-toolbar { display:flex; justify-content:space-between; gap:12px; margin:0 0 16px; }
.journal-detail-toolbar .btn { cursor:pointer; }
.journal-paper { background:var(--jd-surface); border:1px solid var(--jd-border); border-radius:18px; padding:26px; box-shadow:0 10px 30px rgba(17,47,65,.06); }
.journal-detail-root .journal-paper-header { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; min-height:0; margin:0; padding:18px 20px; border:1px solid #dce7eb; border-bottom:3px solid #0d6681; border-radius:14px; background:#edf5f7 !important; color:#173b50 !important; }
.journal-detail-root .journal-brand { color:#0d6681 !important; font-weight:800; letter-spacing:.04em; }
.journal-detail-root .journal-paper-header h1 { margin:8px 0; font-size:24px; line-height:1.35; color:#173b50 !important; }
.journal-detail-root .journal-entry-kind { display:inline-flex; padding:5px 11px; border-radius:999px; background:#dcecf1 !important; color:#365a6b !important; font-size:12px; }
.journal-detail-root .journal-entry-number small { color:#587888 !important; }
.journal-detail-root .journal-entry-number strong { color:#173b50 !important; }
[data-theme=dark] .journal-detail-root .journal-paper-header { border-color:#346b80; border-bottom-color:#48bfcc; background:#0b2e42 !important; color:#f1f7fa !important; }
[data-theme=dark] .journal-detail-root .journal-brand { color:#68d7e0 !important; }
[data-theme=dark] .journal-detail-root .journal-paper-header h1,
[data-theme=dark] .journal-detail-root .journal-entry-number strong { color:#f1f7fa !important; }
[data-theme=dark] .journal-detail-root .journal-entry-number small { color:#bdd1d9 !important; }
[data-theme=dark] .journal-detail-root .journal-entry-kind { background:#19445a !important; color:#d4e6ed !important; }
.journal-entry-number { display:grid; gap:6px; text-align:left; }
[dir=rtl] .journal-entry-number { text-align:right; }
.journal-entry-number small,.journal-entry-meta small { color:var(--jd-muted); }
.journal-entry-number strong { font-size:22px; }
.journal-entry-meta { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; padding:18px 0; }
.journal-entry-meta section { display:grid; gap:6px; padding:12px; background:var(--jd-soft); border:1px solid var(--jd-border); border-radius:12px; }
.journal-entry-meta strong { overflow-wrap:anywhere; }
.journal-detail-lines { border:1px solid var(--jd-border); border-radius:12px; }
.journal-detail-lines table { min-width:760px; }
.journal-detail-lines th,.journal-detail-lines td { white-space:normal; }
.journal-detail-root[dir=ltr] .journal-detail-lines table { direction:ltr; }
.journal-detail-root[dir=ltr] .journal-detail-lines th,
.journal-detail-root[dir=ltr] .journal-detail-lines td { direction:ltr; text-align:left; }
.journal-detail-root[dir=ltr] .journal-detail-lines th:nth-child(4),
.journal-detail-root[dir=ltr] .journal-detail-lines th:nth-child(5),
.journal-detail-root[dir=ltr] .journal-detail-lines td:nth-child(4),
.journal-detail-root[dir=ltr] .journal-detail-lines td:nth-child(5) { text-align:right; }
.journal-total-row th { background:var(--jd-soft); color:var(--jd-text); font-weight:800; }
.journal-balance { margin-top:14px; padding:11px 14px; border-radius:10px; font-weight:700; }
.journal-balance.is-balanced { color:#147553; background:#eaf7f0; }
.journal-balance.is-unbalanced { color:#a52c36; background:#fff0f0; }
@media(max-width:700px) { .journal-paper { padding:16px; } .journal-paper-header { flex-direction:column; } .journal-entry-meta { grid-template-columns:1fr; } .journal-detail-toolbar { flex-wrap:wrap; } }
@media print {
    body.admin-page:has(.journal-detail-root) .admin-main > * { display:none !important; }
    body.admin-page:has(.journal-detail-root) .admin-main > *:has(.journal-detail-root) { display:block !important; }
    body.admin-page:has(.journal-detail-root) .journal-detail-root { display:block !important; width:100% !important; max-width:none !important; margin:0 !important; padding:0 !important; }
    .journal-detail-toolbar { display:none !important; }
    .admin-topbar,.admin-mobile-menu-bar { display:none !important; }
    .journal-detail-root { color:#172b3a !important; }
    .journal-paper { padding:0 !important; border:0 !important; border-radius:0 !important; box-shadow:none !important; background:#fff !important; color:#172b3a !important; }
    .journal-detail-root .journal-paper-header { border-color:#ccd8de !important; background:#f2f5f7 !important; color:#172b3a !important; }
    .journal-detail-root .journal-brand { color:#0d6681 !important; }
    .journal-detail-root .journal-paper-header h1,.journal-detail-root .journal-entry-number strong,.journal-detail-root .journal-entry-meta strong { color:#172b3a !important; }
    .journal-entry-kind,.journal-entry-meta section,.journal-total-row th { background:#f2f5f7 !important; color:#344c5b !important; }
    .journal-detail-root .journal-entry-meta small,.journal-detail-root .journal-entry-number small { color:#617987 !important; }
    .journal-balance { background:#eef8f2 !important; color:#147553 !important; }
    .journal-detail-lines { overflow:visible !important; border-color:#dce4e8 !important; }
    .journal-detail-lines table { min-width:0 !important; }
}
</style>
