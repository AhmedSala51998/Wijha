{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<article class="admin-user-card admin-directory-card">
    <div class="admin-user-main">
        <span class="admin-user-avatar" aria-hidden="true">{{ $initial }}
        </span>
        <div class="admin-user-identity">
            <strong>{{ $name ?: "عميل بدون اسم" }}
            </strong>
            <span>{!! $adminToolsService->adminIcon("mail") !!}{{ $u["email"] }}
            </span>
        </div>
    </div>
    <div class="admin-user-meta">
        <span>
            <small>تاريخ التسجيل
            </small>
            <strong>{{ $u["created_at"] }}
            </strong>
        </span>
        <span class="admin-user-bookings">
            <small>الحجوزات
            </small>
            <strong>{{ $u["bookings"] }}
            </strong>
        </span>
    </div>
    <a class="btn secondary admin-user-action" 
        href="{{ $siteContextService->url('/admin/bookings', ['customer' => (int) $u['id']]) }}">{!! 
        $adminToolsService->adminIcon("bookings") !!}
        <span>عرض الحجوزات
        </span>
    </a>
</article>
