{{-- @preserve-markup --}}
<section class="admin-stat-charts" aria-label="{{ $english ? 'Booking statistics for the last six months' : 'إحصائيات الحجوزات خلال آخر ستة أشهر' }}">
    <div class="box admin-chart-card">
        <div class="admin-chart-heading">
            <div>
                <span class="eyebrow dark">{{ $english ? 'Six-month trend' : 'الاتجاه خلال ٦ أشهر' }}
                </span>
                <h2>{{ $english ? 'Booking activity' : 'حركة الحجوزات' }}
                </h2>
                <small>{{ $english ? 'Hover over a bar for details, or select it to open that month’s bookings' : 'مرّر على العمود للتفاصيل واضغط لفتح حجوزات الشهر' }}
                </small>
            </div>
            <span class="admin-chart-mark">{!! $adminIcon('plane') !!}
            </span>
        </div>
        <div class="admin-bar-chart" aria-label="{{ $english ? 'Monthly bookings' : 'عدد الحجوزات شهريًا' }}">
