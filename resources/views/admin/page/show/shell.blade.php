{{-- @preserve-markup --}}
<section class="shell section">
    <div class="admin-layout">
        <div class="admin-mobile-menu-bar">
            <span class="admin-mobile-brand">
                <span class="admin-mobile-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48">
                        <path d="M8 30 39 8 29 40 23 26Z"/>
                        <circle cx="15" cy="13" r="2"/>
                    </svg>
                </span>
                <span class="admin-mobile-brand-copy">وجهة 
                    <small>إدارة العمليات
                    </small>
                </span>
            </span>
            <div class="admin-mobile-menu-tools">
                <button type="button" class="admin-mobile-menu-toggle" data-admin-menu-toggle 
                    aria-expanded="false" aria-controls="admin-sidebar" aria-label="فتح قائمة الإدارة">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span>القائمة
                    </span>
                </button>
            </div>
        </div>{!! $adminToolsService->adminNavigation($tab) !!}
        <div class="admin-main admin-main-{{ $tab }}">
            <div class="admin-topbar">
                <div>
                    @php($topbarEnglish = $siteContextService->currentLanguage() === 'en')
                    <div class="eyebrow dark">{{ $topbarEnglish ? 'Wijha administration' : 'إدارة وجهة' }}
                    </div>
                    <h1>{{ match ($tab) {
                        'payments' => $topbarEnglish ? 'Payment methods' : 'طرق الدفع',
                        'roles' => $topbarEnglish ? 'Roles & permissions' : 'الأدوار والصلاحيات','accounting' => 'المحاسبة','bookings' => 'إدارة الحجوزات','hotels' 
                        => 'إدارة الفنادق','statistics' => 'الإحصائيات','services' => 'الخدمات 
                        والتطوير','users' => 'العملاء','airlines' => 'شركات الطيران','staff' => 'إدارة 
                        الموظفين','audit' => 'سجل التعديلات','slides' => 'شرائح الرئيسية','content' => 
                        'محتوى الرئيسية','faq' => 'الأسئلة الشائعة','calendar' => 'تقويم الرحلات','offers' 
                        => 'العروض','pricing' => 'التسعير والمنتجات',default => $tab === 'reports' ? 
                        'التقارير' : 'لوحة الإدارة',} }}
                    </h1>
                </div>
                <div class="admin-topbar-actions">
                    <a class="admin-language-toggle" href="{{ $travelBookingService->languageLink($siteContextService->currentLanguage() === 'en' ? 'ar' : 'en') }}"
                        lang="{{ $siteContextService->currentLanguage() === 'en' ? 'ar' : 'en' }}"
                        aria-label="{{ $siteContextService->currentLanguage() === 'en' ? 'التبديل إلى العربية' : 'Switch to English' }}"
                        title="{{ $siteContextService->currentLanguage() === 'en' ? 'التبديل إلى العربية' : 'Switch to English' }}">
                        <svg class="admin-language-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path>
                        </svg>
                        <span class="admin-language-label">{{ $siteContextService->currentLanguage() === 'en' ? 'العربية' : 'English' }}</span>
                    </a>
                    <button type="button" class="admin-theme-toggle" data-admin-theme-toggle 
                        aria-label="تفعيل الوضع الداكن" aria-pressed="false">
                        <span class="admin-theme-icon" aria-hidden="true">
                            <svg class="theme-glyph moon" viewBox="0 0 24 24" fill="none" 
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" 
                                stroke-linejoin="round">
                            <path d="M20.2 15.6A8.5 8.5 0 0 1 8.4 3.8 8.5 8.5 0 1 0 20.2 15.6Z"/>
                            </svg>
                            <svg class="theme-glyph sun" viewBox="0 0 24 24" fill="none" 
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" 
                                stroke-linejoin="round">
                            <circle cx="12" cy="12" r="4"/>
                            <path 
                                d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.5 1.5m11.2 11.2 1.5 1.5M19.1 
                                4.9l-1.5 1.5M6.4 17.6l-1.5-1.5"/>
                            </svg>
                        </span>
                    </button>
                    <form method="post" action="{{ route('portal.session', request()->query()) }}">
                        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                        <button class="btn secondary" name="logout" value="1">
                            <span class="admin-logout-icon">{!! $adminToolsService->adminIcon('logout') !!}
                            </span>
                            <span>خروج
                            </span>
                        </button>
                    </form>
                </div>
            </div>
            @if($message)
                <div class="note admin-notification" 
                    data-type="{!! preg_match('/^(تم|أضيف|حُفظ|حفظ|تمت)/u', $message) ? 'success' : 'error' 
                    !!}">{{ $message }}
                </div>
            @endif()
