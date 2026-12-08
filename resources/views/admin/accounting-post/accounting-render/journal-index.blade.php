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
<section class="box journal-index-box">
    <div class="accounting-box-heading">
        <div>
            <h2>{{ $listingTitle }}</h2>
            <p>{{ $detailView === 'journal'
                ? ($isEnglish ? 'Each entry appears once. Open details to review all debit and credit lines.' : 'يظهر كل قيد مرة واحدة. افتح التفاصيل لمراجعة حركاته المدينة والدائنة.')
                : ($isEnglish ? 'Each voucher shows its reference, payment method, amount, and linked journal.' : 'يعرض كل سند رقمه المرجعي وطريقة القبض أو الصرف والمبلغ ورقم القيد المرتبط.') }}</p>
        </div>
        <span class="accounting-count">{{ $entries->count() }} {{ $detailView === 'journal' ? ($isEnglish ? 'entries' : 'قيد') : ($detailView === 'receipt' ? ($isEnglish ? 'receipts' : 'سند قبض') : ($isEnglish ? 'payments' : 'سند صرف')) }}</span>
    </div>
    <div class="accounting-table journal-index-table">
        <table>
            <thead>
                <tr>
                    <th>{{ $isEnglish ? 'Date' : 'التاريخ' }}</th>
                    @if($detailView === 'journal')
                        <th>{{ $isEnglish ? 'Entry no.' : 'رقم القيد' }}</th>
                    @else
                        <th>{{ $isEnglish ? 'Voucher reference' : 'الرقم المرجعي للسند' }}</th>
                        <th>{{ $isEnglish ? 'Journal no.' : 'رقم القيد' }}</th>
                    @endif
                    <th>{{ $isEnglish ? 'Type' : 'النوع' }}</th>
                    <th>{{ $isEnglish ? 'Description / party' : 'البيان / الطرف' }}</th>
                    @if($detailView === 'journal')
                        <th>{{ $isEnglish ? 'Lines' : 'عدد الحركات' }}</th>
                        <th>{{ $isEnglish ? 'Total debit' : 'إجمالي المدين' }}</th>
                        <th>{{ $isEnglish ? 'Total credit' : 'إجمالي الدائن' }}</th>
                    @else
                        <th>{{ $isEnglish ? 'Payment method' : 'طريقة القبض / الصرف' }}</th>
                        <th>{{ $isEnglish ? 'Invoice' : 'الفاتورة المرتبطة' }}</th>
                        <th>{{ $isEnglish ? 'Amount' : 'المبلغ' }}</th>
                    @endif
                    <th>{{ $isEnglish ? 'Details' : 'التفاصيل' }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>{{ $entry['entry_date'] }}</td>
                        @if($detailView === 'journal')
                            <td>#{{ (int) $entry['id'] }}</td>
                        @else
                            <td><strong>{{ $entry['voucher_number'] }}</strong></td>
                            <td><a href="{{ $siteContextService->url('/admin/accounting', ['view' => 'journal', 'entry' => $entry['entry_token']]) }}">#{{ (int) $entry['id'] }}</a></td>
                        @endif
                        <td>{{ $detailView !== 'journal'
                            ? ($entry['voucher_type'] === 'receipt'
                                ? ($isEnglish ? 'Receipt voucher' : 'سند قبض')
                                : ($isEnglish ? 'Payment voucher' : 'سند صرف'))
                            : ($sourceLabels[$entry['source_type']][$isEnglish ? 0 : 1] ?? ($isEnglish ? 'Entry' : 'قيد')) }}</td>
                        <td class="journal-description-cell">
                            <strong>{{ $isEnglish ? (($entry['description_en'] ?? '') ?: $entry['description']) : $entry['description'] }}</strong>
                            @if(trim((string) ($entry['voucher_party'] ?? $entry['supplier'] ?? '')) !== '')
                                <small>{{ $entry['voucher_party'] ?? $entry['supplier'] }}</small>
                            @endif
                        </td>
                        @if($detailView !== 'journal')
                            <td>{{ match ($entry['payment_method'] ?? 'unspecified') {
                                'cash' => $isEnglish ? 'Cash' : 'نقدًا',
                                'bank_transfer' => $isEnglish ? 'Bank transfer' : 'تحويل بنكي',
                                'cheque' => $isEnglish ? 'Cheque' : 'شيك',
                                'card' => $isEnglish ? 'Card / network' : 'شبكة',
                                'electronic' => $isEnglish ? 'Electronic payment' : 'دفع إلكتروني',
                                'other' => $isEnglish ? 'Other' : 'أخرى',
                                default => $isEnglish ? 'Not specified' : 'غير محددة',
                            } }}</td>
                        @endif
                        @if($detailView === 'journal')
                            <td>{{ (int) $entry['line_count'] }}</td>
                            <td>{{ $travelBookingService->money($entry['total_debit']) }}</td>
                            <td>{{ $travelBookingService->money($entry['total_credit']) }}</td>
                        @else
                            <td>{{ $entry['invoice_number'] ?: '—' }}</td>
                            <td><strong>{{ $travelBookingService->money($entry['voucher_amount']) }}</strong></td>
                        @endif
                        <td>
                            <a class="btn secondary journal-detail-link"
                               href="{{ $siteContextService->url('/admin/accounting', array_merge(request()->query(), ['view' => $detailView, $detailTokenParam => $entry['entry_token']])) }}">
                                {{ $isEnglish ? 'View details' : ($detailView === 'journal' ? 'تفاصيل القيد' : 'تفاصيل السند') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $detailView === 'journal' ? 8 : 9 }}">{{ $isEnglish ? 'No records match these filters.' : 'لا توجد مستندات مطابقة للفلاتر المحددة.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<style>
.journal-index-box .journal-description-cell { white-space: normal; min-width: 220px; }
.journal-index-box .journal-description-cell small { display:block; margin-top:4px; opacity:.72; }
.journal-index-box .journal-detail-link { display:inline-flex; align-items:center; justify-content:center; min-height:36px; white-space:nowrap; }
.journal-index-box .accounting-table table { min-width: 1080px; }
@media(max-width:700px) { .journal-index-box .accounting-box-heading { align-items:flex-start; gap:10px; } }
</style>
