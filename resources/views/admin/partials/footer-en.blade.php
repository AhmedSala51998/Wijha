{{-- @preserve-markup --}}
<footer>
    <div class="shell footer-intro">
        <div>
            <span class="eyebrow">ADMINISTRATION
            </span>
            <h2>Manage Wijha in one place
            </h2>
            <p>Manage bookings, offers, rooms and content from the admin panel.
            </p>
        </div>
        @if($canOpen('offers'))
            <a class="btn" href="/admin/offers">Manage offers ←
            </a>
        @endif()
    </div>
    <div class="shell footer-grid">
        <div>
            <a class="logo footer-logo" href="/admin/dashboard">
                <span class="brand-mark">
                    <svg viewBox="0 0 48 48" aria-hidden="true">
                        <path d="M8 30 39 8 29 40 23 26Z"/>
                        <circle cx="15" cy="13" r="2"/>
                    </svg>
                </span>
                <span class="brand-name">وجهة
                </span>
            </a>
            <p>وجهة · إدارة الحجوزات والرحلات والإقامات والمحتوى.
            </p>
        </div>
        <div>
            <h3>استكشف
            </h3>
            @if($canOpen('offers'))
                <a href="/admin/offers">رحلات الطيران
                </a>
            @endif()
            @if($canOpen('hotels'))
                <a href="/admin/hotels">الفنادق والإقامات
                </a>
            @endif()
            @if($canOpen('faq'))
                <a href="/admin/faq">إدارة الأسئلة الشائعة
                </a>
            @endif()
            @if($canOpen('bookings'))
                <a href="/admin/bookings">إدارة الطلبات
                </a>
            @endif()
        </div>
        <div>
            <h3>إدارة الحسابات
            </h3>
            @if($canOpen('staff'))
                <a href="/admin/staff">إدارة الموظفين
                </a>
            @endif()
            @if($canOpen('dashboard'))
                <a href="/admin/dashboard">نظرة عامة
                </a>
            @endif()
            @if($canOpen('staff'))
                <a href="/admin/staff">الصلاحيات والموظفون
                </a>
            @endif()
        </div>
        <div>
            <h3>{{ __('ui.admin_footer_important_title') }}
            </h3>
            <p>{{ __('ui.admin_footer_changes_note') }}
            </p>
            <p>{{ __('ui.admin_footer_access_note') }}
            </p>
        </div>
        <div>
            <h3>Manage content
            </h3>
            @if($canOpen('content'))
                <a href="/admin/content">محتوى الرئيسية
                </a>
            @endif()
            @if($canOpen('slides'))
                <a href="/admin/slides">شرائح الرئيسية
                </a>
            @endif()
            @if($canOpen('faq'))
                <a href="/admin/faq">الأسئلة الشائعة
                </a>
            @endif()
            @if($canOpen('reports'))
                <a href="/admin/reports">التقارير
                </a>
            @endif()
        </div>
    </div>
    <div class="shell footer-extra">
        <div>
            <h3>Admin sections
            </h3>
            <div class="footer-chips">
                @if($canOpen('audit'))
                    <a href="/admin/audit">سجل التعديلات
                    </a>
                @endif()
                @if($canOpen('pricing'))
                    <a href="/admin/pricing">التسعير والأمتعة
                    </a>
                @endif()
                @if($canOpen('calendar'))
                    <a href="/admin/calendar">تقويم الرحلات
                    </a>
                @endif()
                @if($canOpen('hotels'))
                    <a href="/admin/hotels">الفنادق والغرف
                    </a>
                @endif()
                @if($canOpen('hotels'))
                    <a href="/admin/hotels">الفنادق والغرف
                    </a>
                @endif()
            </div>
        </div>
        <div class="footer-extra-help">
            <span>Need to know more?
            </span>
            @if($canOpen('faq'))
                <a href="/admin/faq">Frequently asked questions ↗
                </a>
            @endif()
        </div>
    </div>
    <div class="shell footer-bottom">
        <span>© {!! date('Y') !!} وجهة. جميع الحقوق محفوظة.
        </span>
        <span>صُنع لتجربة حجز أوضح وأسهل.
        </span>
    </div>
</footer>
