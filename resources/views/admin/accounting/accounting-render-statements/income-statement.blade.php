<?php
$catalog = app(\App\Services\CatalogTranslations::class);
$isEnglish = $siteContextService->currentLanguage() === 'en';
$incomeSections = [
    'operating_revenue' => [
        'title' => $isEnglish ? 'Operating revenue' : 'الإيرادات التشغيلية',
        'total' => $isEnglish ? 'Total operating revenue' : 'إجمالي الإيرادات التشغيلية',
    ],
    'cost_of_sales' => [
        'title' => $isEnglish ? 'Cost of services and sales' : 'تكلفة الخدمات والمبيعات',
        'total' => $isEnglish ? 'Total cost of services and sales' : 'إجمالي تكلفة الخدمات والمبيعات',
    ],
    'operating_expenses' => [
        'title' => $isEnglish ? 'Operating expenses' : 'المصروفات التشغيلية',
        'total' => $isEnglish ? 'Total operating expenses' : 'إجمالي المصروفات التشغيلية',
    ],
    'other_income' => [
        'title' => $isEnglish ? 'Other income' : 'الإيرادات الأخرى',
        'total' => $isEnglish ? 'Total other income' : 'إجمالي الإيرادات الأخرى',
    ],
    'other_expenses' => [
        'title' => $isEnglish ? 'Other expenses and losses' : 'المصروفات والخسائر الأخرى',
        'total' => $isEnglish ? 'Total other expenses and losses' : 'إجمالي المصروفات والخسائر الأخرى',
    ],
    'income_tax' => [
        'title' => $isEnglish ? 'Income tax and zakat expense' : 'مصروف ضريبة الدخل والزكاة',
        'total' => $isEnglish ? 'Total income tax and zakat' : 'إجمالي ضريبة الدخل والزكاة',
    ],
];
?>
<div class="accounting-statement box income-statement">
    <?php foreach ($incomeSections as $category => $section): ?>
        <section class="income-statement-section <?= empty($incomeStatement[$category]) ? 'is-empty' : '' ?>">
            <h3><?= e($section['title']) ?></h3>
            <div class="accounting-statement-lines">
                <?php if (! empty($incomeStatement[$category])): ?>
                    <?php foreach ($incomeStatement[$category] as $row): ?>
                        <div>
                            <span><?= e($row['code'].' · '.$catalog->label($row)) ?></span>
                            <strong><?= $travelBookingService->money($row['amount']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="income-statement-empty">
                        <span><?= e($isEnglish ? 'No accounts recorded for this period' : 'لا توجد حسابات مسجلة لهذا البند خلال الفترة') ?></span>
                        <strong><?= $travelBookingService->money(0) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="statement-total">
                    <span><?= e($section['total']) ?></span>
                    <strong><?= $travelBookingService->money($totals[$category]) ?></strong>
                </div>
            </div>
        </section>

        <?php if ($category === 'cost_of_sales'): ?>
            <div class="income-statement-subtotal">
                <span><?= e($isEnglish ? 'Gross profit' : 'مجمل الربح') ?></span>
                <strong><?= $travelBookingService->money($grossProfit) ?></strong>
            </div>
        <?php elseif ($category === 'operating_expenses'): ?>
            <div class="income-statement-subtotal">
                <span><?= e($isEnglish ? 'Operating profit' : 'الربح التشغيلي') ?></span>
                <strong><?= $travelBookingService->money($operatingProfit) ?></strong>
            </div>
        <?php elseif ($category === 'other_expenses'): ?>
            <div class="income-statement-subtotal">
                <span><?= e($isEnglish ? 'Profit before tax' : 'الربح قبل الضريبة') ?></span>
                <strong><?= $travelBookingService->money($profitBeforeTax) ?></strong>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="income-statement-net <?= $netProfit >= 0 ? 'is-profit' : 'is-loss' ?>">
        <span><?= e($isEnglish ? ($netProfit >= 0 ? 'Net profit' : 'Net loss') : ($netProfit >= 0 ? 'صافي الربح' : 'صافي الخسارة')) ?></span>
        <strong><?= $travelBookingService->money(abs($netProfit)) ?></strong>
    </div>
    <p class="muted income-statement-note">
        <?= e($isEnglish
            ? 'Revenue and expenses are recognized from posted journal entries dated within the selected period. VAT receivable/payable accounts are excluded. Cost of sales is identified by account codes 51xx/52xx or account names; other income, other expenses, and income tax are identified by account code and account name.'
            : 'تُحتسب الإيرادات والمصروفات من قيود اليومية المرحلة بتاريخ يقع ضمن الفترة المحددة. لا تدخل حسابات ضريبة القيمة المضافة المدينة أو الدائنة في قائمة الدخل. تُحدد تكلفة الخدمات والمبيعات برموز 51xx و52xx أو باسم الحساب، وتُحدد البنود الأخرى وضريبة الدخل من رمز الحساب واسمه.') ?>
    </p>
</div>
