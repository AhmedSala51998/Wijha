{{-- @preserve-markup --}}
<form class="box admin-service-card admin-service-settings" 
    method="post" action="{{ route('admin.action.service_pricing_settings', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm() !!}
    <h3>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Booking, fees and loyalty settings' : 'إعدادات الحجز والرسوم والولاء' }}
    </h3>
