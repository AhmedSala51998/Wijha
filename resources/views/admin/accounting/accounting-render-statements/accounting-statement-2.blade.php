{{-- @preserve-markup --}}
@php($isEnglish = $siteContextService->currentLanguage() === 'en')
<div class="accounting-statement box cash-flow-statement">
    <div class="accounting-statement-lines">
        @foreach([
            'operating' => $isEnglish ? 'Cash flows from operating activities' : 'التدفقات النقدية من الأنشطة التشغيلية',
            'investing' => $isEnglish ? 'Cash flows from investing activities' : 'التدفقات النقدية من الأنشطة الاستثمارية',
            'financing' => $isEnglish ? 'Cash flows from financing activities' : 'التدفقات النقدية من الأنشطة التمويلية',
        ] as $activityKey => $activityLabel)
            <div class="statement-section-label cash-flow-section-title">
                <span>{{ $activityLabel }}</span>
            </div>
            <div>
                <span>{{ $isEnglish ? 'Cash received' : 'المتحصلات النقدية' }}</span>
                <strong>{!! $travelBookingService->money($activities[$activityKey]['inflows']) !!}</strong>
            </div>
            <div>
                <span>{{ $isEnglish ? 'Cash paid' : 'المدفوعات النقدية' }}</span>
                <strong>{!! $travelBookingService->money($activities[$activityKey]['outflows']) !!}</strong>
            </div>
            <div class="cash-flow-activity-net">
                <span>{{ $isEnglish ? 'Net cash from activities' : 'صافي التدفق من الأنشطة' }}</span>
                <strong>{!! $travelBookingService->money($activities[$activityKey]['net']) !!}</strong>
            </div>
        @endforeach
        <div class="statement-total">
            <span>{{ $isEnglish ? 'Net increase / (decrease) in cash' : 'صافي الزيادة / (النقص) في النقد' }}</span>
            <strong>{!! $travelBookingService->money($net) !!}</strong>
        </div>
        <div>
            <span>{{ $isEnglish ? 'Cash and cash equivalents at beginning of period' : 'النقد وما في حكمه في بداية الفترة' }}</span>
            <strong>{!! $travelBookingService->money($opening) !!}</strong>
        </div>
        <div class="statement-net">
            <span>{{ $isEnglish ? 'Cash and cash equivalents at end of period' : 'النقد وما في حكمه في نهاية الفترة' }}</span>
            <strong>{!! $travelBookingService->money($closing) !!}</strong>
        </div>
    </div>
    <p class="muted cash-flow-note">
        {{ $isEnglish
            ? 'Calculated from posted journal entries affecting cash and bank accounts (account codes beginning with 11). Linked vouchers are not counted separately. Asset purchases are classified as investing; manual equity and financing-liability entries are classified as financing.'
            : 'تُحسب من قيود اليومية المرحلة التي أثرت فعليًا في حسابات الصندوق والبنك (الحسابات التي تبدأ برمز 11). لا يُعاد احتساب السند المرتبط بالقيد كحركة مستقلة. صُنفت مشتريات الأصول ضمن الاستثمار، والقيود اليدوية على حقوق الملكية والتزامات التمويل ضمن التمويل.' }}
    </p>
</div>
