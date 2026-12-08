{{-- @preserve-markup --}}
</div>
<form class="accounting-period" method="get" action="/admin/accounting">
    <input type="hidden" name="view" value="{{ $view }}">
    {!! $view === 'statements' ? '
    <input type="hidden" name="statement"
        value="' . $siteContextService->h($input->query('statement') ?? 'income') . '">' : '' !!}
    <label>{{ $siteContextService->currentLanguage() === 'en' ? 'From' : 'من' }}
        <input type="date" name="from" value="{{ $from }}">
    </label>
    <label>{{ $siteContextService->currentLanguage() === 'en' ? 'To date' : 'حتى تاريخ' }}
        <input type="date" name="to" value="{{ $to }}">
    </label>
    @if ($view === 'journal')
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'Entry type' : 'نوع القيد' }}
            <select name="entry_type">
                <option value="">{{ $siteContextService->currentLanguage() === 'en' ? 'All types' : 'كل الأنواع' }}</option>
                <option value="manual" @selected(($input->query('entry_type') ?? '') === 'manual')>{{ $siteContextService->currentLanguage() === 'en' ? 'Journal entry' : 'قيد يومية' }}</option>
                <option value="invoice_sale" @selected(($input->query('entry_type') ?? '') === 'invoice_sale')>{{ $siteContextService->currentLanguage() === 'en' ? 'Sales invoice' : 'فاتورة مبيعات' }}</option>
                <option value="invoice_purchase" @selected(($input->query('entry_type') ?? '') === 'invoice_purchase')>{{ $siteContextService->currentLanguage() === 'en' ? 'Purchase invoice' : 'فاتورة مشتريات' }}</option>
                <option value="asset_purchase_invoice" @selected(($input->query('entry_type') ?? '') === 'asset_purchase_invoice')>{{ $siteContextService->currentLanguage() === 'en' ? 'Asset purchase invoice' : 'فاتورة شراء أصل' }}</option>
                <option value="receipt" @selected(($input->query('entry_type') ?? '') === 'receipt')>{{ $siteContextService->currentLanguage() === 'en' ? 'Receipt voucher' : 'سند قبض' }}</option>
                <option value="settlement" @selected(($input->query('entry_type') ?? '') === 'settlement')>{{ $siteContextService->currentLanguage() === 'en' ? 'Invoice collection/payment' : 'تحصيل أو سداد فاتورة' }}</option>
                <option value="booking" @selected(($input->query('entry_type') ?? '') === 'booking')>{{ $siteContextService->currentLanguage() === 'en' ? 'Booking collection' : 'تحصيل حجز' }}</option>
                <option value="payment" @selected(($input->query('entry_type') ?? '') === 'payment')>{{ $siteContextService->currentLanguage() === 'en' ? 'Payment voucher' : 'سند صرف' }}</option>
                <option value="expense" @selected(($input->query('entry_type') ?? '') === 'expense')>{{ $siteContextService->currentLanguage() === 'en' ? 'Expense voucher' : 'سند مصروف' }}</option>
                <option value="asset_depreciation" @selected(($input->query('entry_type') ?? '') === 'asset_depreciation')>{{ $siteContextService->currentLanguage() === 'en' ? 'Asset depreciation' : 'إهلاك أصل' }}</option>
                <option value="payroll" @selected(($input->query('entry_type') ?? '') === 'payroll')>{{ $siteContextService->currentLanguage() === 'en' ? 'Payroll' : 'رواتب' }}</option>
                <option value="reversal" @selected(($input->query('entry_type') ?? '') === 'reversal')>{{ $siteContextService->currentLanguage() === 'en' ? 'Reversal entry' : 'قيد عكسي' }}</option>
                <option value="invoice_credit" @selected(($input->query('entry_type') ?? '') === 'invoice_credit')>{{ $siteContextService->currentLanguage() === 'en' ? 'Credit note' : 'إشعار دائن' }}</option>
                <option value="invoice_debit" @selected(($input->query('entry_type') ?? '') === 'invoice_debit')>{{ $siteContextService->currentLanguage() === 'en' ? 'Debit note' : 'إشعار مدين' }}</option>
                <option value="fx_revaluation" @selected(($input->query('entry_type') ?? '') === 'fx_revaluation')>{{ $siteContextService->currentLanguage() === 'en' ? 'Currency revaluation' : 'إعادة تقييم عملة' }}</option>
            </select>
        </label>
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'Invoice number / customer' : 'رقم الفاتورة أو اسم العميل' }}
            <input type="search" name="invoice" value="{{ $input->query('invoice') ?? '' }}"
                placeholder="{{ $siteContextService->currentLanguage() === 'en' ? 'Invoice number or party name' : 'ابحث برقم الفاتورة أو اسم الطرف' }}">
        </label>
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'Search entries' : 'بحث في القيود' }}
            <input type="search" name="search" value="{{ $input->query('search') ?? '' }}"
                placeholder="{{ $siteContextService->currentLanguage() === 'en' ? 'Entry/document no., description, account' : 'رقم القيد أو المستند أو البيان أو الحساب' }}">
        </label>
    @endif
    <button class="btn">{{ $view === 'journal' ? ($siteContextService->currentLanguage() === 'en' ? 'Apply filters' : 'تطبيق الفلاتر') : ($siteContextService->currentLanguage() === 'en' ? 'Apply period' : 'تطبيق الفترة') }}</button>
    @if ($view === 'journal')
        <a class="btn secondary" href="{{ $siteContextService->url('/admin/accounting', ['view' => 'journal']) }}">{{ $siteContextService->currentLanguage() === 'en' ? 'Clear filters' : 'مسح الفلاتر' }}</a>
    @endif
    <a class="btn secondary"
        href="{{ $siteContextService->url('/admin/accounting', $view === 'journal' ? ['view' => $view, 'from' => $from, 'to' => $to, 'entry_type' => $input->query('entry_type') ?? '', 'invoice' => $input->query('invoice') ?? '', 'search' => $input->query('search') ?? '', 'export' => '1'] : ['view' => $view, 'from' => $from, 'to' => $to, 'export' => '1']) }}">{{ $siteContextService->currentLanguage() === 'en' ? 'Export Excel XLSX' : 'تصدير Excel XLSX' }}</a>
</form>
