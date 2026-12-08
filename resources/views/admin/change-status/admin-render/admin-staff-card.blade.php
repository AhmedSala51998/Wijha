{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<article class="admin-staff-card admin-directory-card">
    <div class="admin-staff-card-head">
        <span class="admin-staff-avatar">{{ $staffInitial }}
        </span>
        <span 
            class="admin-staff-state {!! $r["active"] ? 'is-active' : 'is-disabled' !!}">{!! $r["active"] ? 
            'نشط' : 'معطل' !!}
        </span>
    </div>
    <div class="admin-staff-identity">
        <strong>{{ $staffName }}
        </strong>
        <span>{!! $adminToolsService->adminIcon("mail") !!}{{ $r["email"] }}
        </span>
    </div>
    <div class="admin-staff-role">{!! $adminToolsService->adminIcon("lock") !!}
        <span>{{ $roleLabel }}
        </span>
    </div>
    <a class="btn secondary admin-staff-edit" 
        href="{{ $siteContextService->url('/admin/staff', ['edit' => (int) $r['id']]) }}">{!! 
        $adminToolsService->adminIcon("content") !!}
        <span>تعديل الحساب
        </span>
    </a>
</article>
