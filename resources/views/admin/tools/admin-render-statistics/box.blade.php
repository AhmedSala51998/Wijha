{{-- @preserve-markup --}}
</div>
</div>
<div class="box admin-chart-card">
    <div class="admin-chart-heading">
        <div>
            <span class="eyebrow dark">{{ $english ? 'Demo-paid bookings' : 'الحجوزات المدفوعة تجريبيًا' }}
            </span>
            <h2>{{ $english ? 'Amounts by month' : 'المبالغ حسب الشهر' }}
            </h2>
            <small>{{ $english ? 'Select a month to review its recorded bookings' : 'اضغط على أي شهر لمراجعة الطلبات المسجلة فيه' }}
            </small>
        </div>
        <span class="admin-chart-mark money">{!! $adminIcon('wallet') !!}
        </span>
    </div>
    <div class="admin-horizontal-chart" aria-label="{{ $english ? 'Monthly amounts for demo-paid bookings' : 'المبالغ الشهرية للحجوزات المدفوعة' }}">
