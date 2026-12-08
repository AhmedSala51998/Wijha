{{-- @preserve-markup --}}
@include('admin.tools.admin-navigation.html', ['sections' => $bodySections])
</nav>
<div class="admin-sidebar-note">
    <span class="admin-status-dot">
    </span> النظام يعمل 
    <small>واجهة الإدارة · {!! date('Y-m-d') !!}
    </small>
</div>
</aside>
<button class="admin-sidebar-backdrop" type="button" data-admin-menu-close aria-label="إغلاق القائمة" 
    tabindex="-1" hidden>
</button>
