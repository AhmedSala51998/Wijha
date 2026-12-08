{{-- @preserve-markup --}}
<section class="admin-dashboard-sections">
    <div class="admin-dashboard-section-grid">
        <article class="box admin-dashboard-performance">
            <div class="admin-dashboard-section-head">
                <div>
                    <span class="eyebrow dark">ملخص الأداء
                    </span>
                    <h2>نظرة على الحجوزات
                    </h2>
                </div>
                <span 
                    class="admin-dashboard-section-icon">{!! $adminToolsService->adminIcon("statistics") !!}
                </span>
            </div>
            <div class="admin-dashboard-performance-grid">
                <a href="/admin/bookings" class="admin-dashboard-metric">
                    <span 
                        class="admin-dashboard-metric-icon flight">{!! 
                        $adminToolsService->adminIcon("plane") !!}
                    </span>
                    <span>
                        <small>حجوزات الطيران
                        </small>
                        <strong>{{ $stats["flights"] }}
                        </strong>
                    </span>
                    <b>{{ $flightShare }}%
                    </b>
                </a>
                <a href="/admin/bookings?kind=hotel" class="admin-dashboard-metric">
                    <span 
                        class="admin-dashboard-metric-icon hotel">{!! 
                        $adminToolsService->adminIcon("hotel") !!}
                    </span>
                    <span>
                        <small>حجوزات الفنادق
                        </small>
                        <strong>{{ $stats["hotels"] }}
                        </strong>
                    </span>
                    <b>{{ $hotelShare }}%
                    </b>
                </a>
            </div>
            <div class="admin-dashboard-sharebar" role="img" 
                aria-label="توزيع الخدمات: طيران {{ $flightShare }}% وفنادق {{ $hotelShare }}%">
                <i class="flight" style="width:{{ $flightShare }}%">
                </i>
                <i class="hotel" style="width:{{ $hotelShare }}%">
                </i>
            </div>
            <div class="admin-dashboard-legend">
                <span>
                    <i class="flight">
                    </i> الطيران
                </span>
                <span>
                    <i class="hotel">
                    </i> الفنادق
                </span>
            </div>
        </article>
        <article class="box admin-dashboard-followup">
            <div class="admin-dashboard-section-head">
                <div>
                    <span class="eyebrow dark">قائمة المتابعة
                    </span>
                    <h2>حالات تحتاج إجراء
                    </h2>
                </div>
                <span 
                    class="admin-dashboard-section-icon amber">{!! $adminToolsService->adminIcon("clock") 
                    !!}
                </span>
            </div>
            <div class="admin-dashboard-status-row">
                <span class="admin-dashboard-status-mark pending">
                </span>
                <div>
                    <strong>بانتظار الدفع
                    </strong>
                    <small>طلبات لم يكتمل سدادها
                    </small>
                </div>
                <b>{{ $stats["pending"] }}
                </b>
                <a href="/admin/bookings?status=pending_payment">فتح
                </a>
            </div>
            <div class="admin-dashboard-status-row">
                <span class="admin-dashboard-status-mark paid">
                </span>
                <div>
                    <strong>مدفوع بالبطاقة
                    </strong>
                    <small>تم التحقق من الدفع عبر ميسر
                    </small>
                </div>
                <b>{{ $stats["paid_count"] }}
                </b>
                <a href="/admin/bookings?status=paid">فتح
                </a>
            </div>
            <div class="admin-dashboard-followup-meter">
                <span>نسبة الحجوزات المدفوعة
                </span>
                <strong>{{ $paidShare }}%
                </strong>
                <i>
                    <b style="width:{{ $paidShare }}%">
                    </b>
                </i>
                <small>نسبة الطلبات المسجلة كمدفوعة تجريبيًا
                </small>
            </div>
        </article>
    </div>
