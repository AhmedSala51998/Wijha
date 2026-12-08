{{-- @preserve-markup --}}
<div class="admin-notifications-empty">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'No notifications have been recorded yet.' : 'لا توجد إشعارات مسجلة حتى الآن.' }}
</div>
