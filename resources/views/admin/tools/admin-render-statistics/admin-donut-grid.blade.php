{{-- @preserve-markup --}}
</div>
</div>
<div 
    class="admin-donut-grid">{!! $adminDonutChart($english ? 'By service' : 'حسب الخدمة', $english ? 'Rate by flights and hotels' : 'النسبة بين الطيران والفنادق', $english ? 'Hover over a slice for details, or select a service to open its bookings' : 'مرّر على الشريحة للتفاصيل أو اختر نوع الخدمة لفتح حجوزاته', 'pie', [['label' => $english ? 'Flights' : 'الطيران', 'count' => $flights, 
    'class' => 'flight', 'href' => $siteContextService->url('/admin/bookings', [ 'kind' => 
    'flight'])], ['label' => $english ? 'Hotels' : 'الفنادق', 'count' => $hotels, 'class' => 'hotel', 'href' => 
    $siteContextService->url('/admin/bookings', [ 'kind' => 'hotel'])]], $flights + $hotels) 
    !!}{!! $adminDonutChart($english ? 'Request status' : 'حالة الطلب', $english ? 'Booking status rates' : 'نسبة حالات الحجوزات', $english ? 'Hover over a slice or select a status to view matching bookings' : 'مرّر على الشريحة أو اختر الحالة لعرض الحجوزات المطابقة', 'bookings', [['label' => $statusLabels['pending_payment'], 'count' => 
    $statusCounts['pending_payment'], 'class' => 'pending', 'href' => 
    $siteContextService->url('/admin/bookings', [ 'status' => 'pending_payment'])], ['label' 
    => $statusLabels['paid'], 'count' => $statusCounts['paid'], 'class' => 'paid', 'href' => 
    $siteContextService->url('/admin/bookings', [ 'status' => 'paid'])], ['label' =>
    $statusLabels['paid_demo'], 'count' => $statusCounts['paid_demo'], 'class' => 'paid-demo', 'href' =>
    $siteContextService->url('/admin/bookings', [ 'status' => 'paid_demo'])], ['label' => 
    $statusLabels['company_credit'], 'count' => $statusCounts['company_credit'], 'class' => 'credit', 'href' => 
    $siteContextService->url('/admin/bookings', [ 'status' => 'company_credit'])], ['label' =>
    $statusLabels['cancelled'], 'count' => $statusCounts['cancelled'], 'class' => 'cancelled', 'href' => 
    $siteContextService->url('/admin/bookings', [ 'status' => 'cancelled'])]], 
    array_sum($statusCounts)) !!}
</div>
</section>
<p 
    class="muted admin-stats-note">{{ $english ? 'Card payments are verified by Moyasar before a booking is confirmed. Legacy demo payments are labeled separately.' : 'يتم التحقق من مدفوعات البطاقات عبر ميسر قبل تأكيد الحجز، وتظهر المدفوعات التجريبية القديمة منفصلة.' }}
</p>
