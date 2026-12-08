{{-- @preserve-markup --}}
<div class="box admin-chart-card admin-status-chart">
    <div class="admin-chart-heading">
        <div>
            <span class="eyebrow dark">{{ $english ? 'Request status' : 'حالة الطلبات' }}
            </span>
            <h2>{{ $english ? 'Booking status breakdown' : 'توزيع حالات الحجز' }}
            </h2>
            <small>{{ $english ? 'Select a status to open matching bookings' : 'اضغط على الحالة لفتح قائمة الحجوزات المطابقة' }}
            </small>
        </div>
        <span class="admin-chart-mark">{!! $adminIcon('bookings') !!}
        </span>
    </div>
    <div class="admin-status-meter">
