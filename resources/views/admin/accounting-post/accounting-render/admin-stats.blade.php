{{-- @preserve-markup --}}
<div class="admin-stats accounting-stats">
    <div class="box accounting-stat-card income">
        <span class="accounting-stat-icon">{!! $adminToolsService->adminIcon('wallet') !!}
        </span>
        <span class="accounting-stat-copy">
            <span>إجمالي الإيرادات المسجلة
            </span>
            <strong>{!! $travelBookingService->money($totals['income']) !!}
            </strong>
            <small>إجمالي الإيرادات المرحلة خلال الفترة
            </small>
        </span>
    </div>
    <div class="box accounting-stat-card expenses">
        <span class="accounting-stat-icon">{!! $adminToolsService->adminIcon('reports') !!}
        </span>
        <span class="accounting-stat-copy">
            <span>مصروفات الفترة
            </span>
            <strong>{!! $travelBookingService->money($totals['expenses']) !!}
            </strong>
            <small>المصروفات المرحلة خلال الفترة
            </small>
        </span>
    </div>
    <div class="box accounting-stat-card net">
        <span class="accounting-stat-icon">{!! $adminToolsService->adminIcon('statistics') !!}
        </span>
        <span class="accounting-stat-copy">
            <span>صافي التشغيل
            </span>
            <strong>{!! $travelBookingService->money((float) $totals['income'] - (float) 
                $totals['expenses']) !!}
            </strong>
            <small>الإيرادات ناقص المصروفات
            </small>
        </span>
    </div>
    <div class="box accounting-stat-card entries">
        <span class="accounting-stat-icon">{!! $adminToolsService->adminIcon('accounting') !!}
        </span>
        <span class="accounting-stat-copy">
            <span>عدد القيود
            </span>
            <strong>{{ $totals['entries'] }}
            </strong>
            <small>القيود المسجلة خلال الفترة
            </small>
        </span>
    </div>
</div>
<section class="accounting-revenue" aria-label="تفصيل الإيرادات حسب الخدمة">
    <article class="box accounting-revenue-card flight">
        <div class="accounting-revenue-icon">{!! $adminToolsService->adminIcon('takeoff') !!}
        </div>
        <div class="accounting-revenue-copy">
            <span>إيرادات الطيران
            </span>
            <strong>{!! $travelBookingService->money((array_values($flightQ->first(null, []))[0] ?? false)) !!}
            </strong>
            <small>من الحجوزات المدفوعة ضمن الفترة
            </small>
        </div>
        <span class="accounting-revenue-tag">الطيران
        </span>
    </article>
    <article class="box accounting-revenue-card hotel">
        <div class="accounting-revenue-icon">{!! $adminToolsService->adminIcon('hotel') !!}
        </div>
        <div class="accounting-revenue-copy">
            <span>إيرادات الفنادق
            </span>
            <strong>{!! $travelBookingService->money((array_values($hotelQ->first(null, []))[0] ?? false)) !!}
            </strong>
            <small>من الحجوزات المدفوعة ضمن الفترة
            </small>
        </div>
        <span class="accounting-revenue-tag">الفنادق
        </span>
    </article>
</section>
