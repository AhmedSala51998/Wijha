{{-- @preserve-markup --}}
<section class="admin-notifications-workspace">
    <div class="admin-notifications-heading">
        <div>
            <span class="eyebrow dark">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Message center' : 'مركز الرسائل' }}
            </span>
            <h2>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Notification queue' : 'قائمة الإشعارات' }}
            </h2>
            <p>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Latest 100 notifications, delivery details, and retry controls.' : 'آخر 100 إشعار وبيانات الإرسال وإمكانية إعادة المحاولة.' }}
            </p>
        </div>
        <span class="admin-notifications-mark">{!! $adminToolsService->adminIcon('mail') !!}
        </span>
    </div>
