{{-- @preserve-markup --}}
<div class="box bankrec-session" id="bankrec-report">
    <div class="accounting-box-heading">
        <div>
            <span class="eyebrow dark">{!! $draft ? 'مسودة قابلة للتعديل' : 'تقرير تسوية مكتملة' !!}
            </span>
            <h2>{{ $rec['account_code'] . ' · ' . $rec['account_name'] }}
            </h2>
            <p>{{ $rec['period_start'] . ' إلى ' . $rec['period_end'] }}
            </p>
        </div>
        <div class="bankrec-report-actions">
            <button type="button" class="btn secondary" onclick="window.print()">طباعة التقرير
            </button>
            <a class="btn secondary" 
                href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'bank', 
                'reconciliation_id' => $selected, 'export' => '1']) }}">تنزيل XLSX
            </a>
            @if($draft)
                <form method="post" action="{{ route('admin.action.accounting_bankrec_complete', request()->query()) }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="action" value="accounting_bankrec_complete">
                    <input type="hidden" name="return_view" value="bank">
                    <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
                    <button 
                        class="btn" {!! $totals['statement_lines'] && $totals['matched_lines'] === 
                        $totals['statement_lines'] && abs($totals['statement_balance_difference']) <= 0.01 
                        && abs($totals['opening_difference']) <= 0.01 && abs($totals['difference']) <= 0.01 
                        ? '' : 'disabled' !!}>إكمال التسوية
                    </button>
                </form>
            @else()
                <form method="post" action="{{ route('admin.action.accounting_bankrec_reopen', request()->query()) }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="action" value="accounting_bankrec_reopen">
                    <input type="hidden" name="return_view" value="bank">
                    <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
                    <button class="btn secondary">إعادة فتح التسوية
                    </button>
                </form>
            @endif()
        </div>
    </div>
    @if($draft)
        <form method="post" class="accounting-form bankrec-balance-form" action="{{ route('admin.action.accounting_bankrec_update', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_bankrec_update">
            <input type="hidden" name="return_view" value="bank">
            <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
            <label>رصيد بداية كشف البنك
                <input type="number" step="0.01" name="opening_balance" 
                    value="{{ $rec['opening_balance'] }}" required>
            </label>
            <label>رصيد نهاية كشف البنك
                <input type="number" step="0.01" name="closing_balance" 
                    value="{{ $rec['closing_balance'] }}" required>
            </label>
            <label>ملاحظة
                <input name="notes" maxlength="250" value="{{ $rec['notes'] ?? '' }}">
            </label>
            <button class="btn secondary">حفظ أرصدة الكشف
            </button>
        </form>
    @endif()
    <div class="bankrec-summary">
        <section>
            <small>رصيد بداية كشف البنك
            </small>
            <strong>{!! $travelBookingService->money($rec['opening_balance']) !!}
            </strong>
        </section>
        <section>
            <small>رصيد افتتاحي دفتر الأستاذ
            </small>
            <strong>{!! $travelBookingService->money($totals['book_opening']) !!}
            </strong>
        </section>
        <section>
            <small>فرق الرصيد الافتتاحي بعد المعلّق
            </small>
            <strong>{!! $travelBookingService->money($totals['opening_difference']) !!}
            </strong>
        </section>
        <section>
            <small>رصيد نهاية كشف البنك
            </small>
            <strong>{!! $travelBookingService->money($rec['closing_balance']) !!}
            </strong>
        </section>
        <section>
            <small>الشيكات / المدفوعات المعلقة
            </small>
            <strong>{!! $travelBookingService->money($totals['outstanding_withdrawals']) !!}
            </strong>
        </section>
        <section>
            <small>الإيداعات المعلقة
            </small>
            <strong>{!! $travelBookingService->money($totals['outstanding_deposits']) !!}
            </strong>
        </section>
        <section>
            <small>رصيد البنك المعدل
            </small>
            <strong>{!! $travelBookingService->money($totals['adjusted_bank']) !!}
            </strong>
        </section>
        <section>
            <small>رصيد دفتر الأستاذ
            </small>
            <strong>{!! $travelBookingService->money($totals['book_closing']) !!}
            </strong>
        </section>
        <section class="{!! abs($totals['difference']) <= 0.01 ? 'balanced' : 'unbalanced' !!}">
            <small>فرق الأرصدة الختامية
            </small>
            <strong>{!! $travelBookingService->money($totals['difference']) !!}
            </strong>
        </section>
        <section 
            class="{!! abs($totals['statement_balance_difference']) <= 0.01 ? 'balanced' : 'unbalanced' 
            !!}">
            <small>فرق حركة الكشف مع رصيده
            </small>
            <strong>{!! $travelBookingService->money($totals['statement_balance_difference']) !!}
            </strong>
        </section>
    </div>
    @if($draft)
        <div class="checkout-grid bankrec-import-grid" id="bankrec-import">
            <div class="box bankrec-import-card">
                <div class="bankrec-upload-heading">
                    <span class="bankrec-upload-icon">{!! $adminToolsService->adminIcon('upload') !!}
                    </span>
                    <div>
                        <h3>رفع كشف البنك
                        </h3>
                        <p>ارفع CSV أو Excel XLSX، ثم اعرض المعاينة للتحقق من الحركات قبل استيرادها.
                        </p>
                    </div>
                </div>
                <form method="post" enctype="multipart/form-data" data-bankrec-upload-form action="{{ route('admin.action.accounting_bankrec_import', request()->query()) }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="action" value="accounting_bankrec_import">
                    <input type="hidden" name="return_view" value="bank">
                    <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
                    <label class="bankrec-dropzone" data-bankrec-dropzone>
                        <input type="file" name="statement_csv" 
                            accept=".csv,.xlsx,text/csv,
                            application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required 
                            data-bankrec-file>
                        <span class="bankrec-dropzone-art">{!! $adminToolsService->adminIcon('plus') !!}
                        </span>
                        <strong data-bankrec-file-name>اسحب الملف هنا أو اضغط للاختيار
                        </strong>
                        <small>CSV أو XLSX · حتى 10 ميجابايت
                        </small>
                        <span class="bankrec-file-meta" data-bankrec-file-meta>لم يتم اختيار ملف
                        </span>
                    </label>
                    <div class="bankrec-upload-actions">
                        <button type="button" 
                            class="btn secondary" data-bankrec-preview disabled>معاينة الكشف
                        </button>
                        <button class="btn" data-bankrec-import disabled>استيراد الحركات
                        </button>
                    </div>
                    <a class="text-link bankrec-template-link" 
                        href="/assets/bank-statement-template.csv">تحميل نموذج CSV
                    </a>
                    <div class="bankrec-preview" data-bankrec-preview-box hidden aria-live="polite">
                    </div>
                </form>
                <p 
                    class="muted bankrec-upload-note">التاريخ والوصف والمبلغ مطلوبة، ويجب أن تقع التواريخ 
                    داخل فترة التسوية. سيُعرض أول 10 حركات في المعاينة.
                </p>
            </div>
            <div class="box">
                <h3>إضافة حركة يدويًا
                </h3>
                <p class="muted">استخدم الإدخال اليدوي للحركات الفردية أو التصحيحات البسيطة.
                </p>
                <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_bankrec_line', request()->query()) }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="action" value="accounting_bankrec_line">
                    <input type="hidden" name="return_view" value="bank">
                    <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
                    <label>التاريخ
                        <input type="date" name="statement_date" min="{{ $rec['period_start'] }}" 
                            max="{{ $rec['period_end'] }}" required>
                    </label>
                    <label>الوصف
                        <input name="description" maxlength="250" required>
                    </label>
                    <label>المرجع
                        <input name="reference" maxlength="100">
                    </label>
                    <label>المبلغ (الإيداع + / السحب −)
                        <input type="number" step="0.01" name="signed_amount" required>
                    </label>
                    <button class="btn">إضافة الحركة
                    </button>
                </form>
            </div>
        </div>
    @endif()
