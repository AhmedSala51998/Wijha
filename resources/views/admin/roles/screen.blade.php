@php
    $english = $language === 'en';
    $t = $english ? [
    'title' => 'Roles & permissions',
    'intro' => 'Control access to every administration page and action.',
    'root' => 'Root administrator',
    'root_note' => 'The root administrator always has every permission.',
    'roles' => 'Roles',
    'new_role' => 'Create a role',
    'role_key' => 'Role key',
    'name_ar' => 'Name in Arabic',
    'name_en' => 'Name in English',
    'permissions' => 'Permissions',
    'pages' => 'Administration pages',
    'actions' => 'Administration actions',
    'save' => 'Save role and permissions',
    'create' => 'Create role',
    'delete' => 'Delete role',
    'assign' => 'Assign roles to staff',
    'staff' => 'Staff member',
    'role' => 'Role',
    'assign_button' => 'Assign role',
    'super_note' => 'Protected system role; granting it gives full access.',
    'empty_staff' => 'No assignable staff members are available.',
    'empty_roles' => 'No roles are available.',
] : [
    'title' => 'الأدوار والصلاحيات',
    'intro' => 'تحكم في الوصول إلى كل صفحة وإجراء داخل الإدارة.',
    'root' => 'المدير الرئيسي',
    'root_note' => 'المدير الرئيسي يملك كل الصلاحيات تلقائيًا.',
    'roles' => 'الأدوار',
    'new_role' => 'إنشاء دور',
    'role_key' => 'الاسم البرمجي للدور',
    'name_ar' => 'الاسم بالعربية',
    'name_en' => 'الاسم بالإنجليزية',
    'permissions' => 'الصلاحيات',
    'pages' => 'صفحات الإدارة',
    'actions' => 'إجراءات الإدارة',
    'save' => 'حفظ الدور وصلاحياته',
    'create' => 'إنشاء الدور',
    'delete' => 'حذف الدور',
    'assign' => 'إسناد الأدوار للموظفين',
    'staff' => 'الموظف',
    'role' => 'الدور',
    'assign_button' => 'إسناد الدور',
    'super_note' => 'دور نظام محمي؛ إسناده يمنح وصولًا كاملًا.',
    'empty_staff' => 'لا يوجد موظفون متاحون لإسناد الأدوار.',
    'empty_roles' => 'لا توجد أدوار متاحة.',
];
@endphp
<section class="admin-rbac" dir="{{ $english ? 'ltr' : 'rtl' }}">

    <div class="admin-rbac-layout">
        <aside class="admin-rbac-panel">
            <h2>{{ $t['roles'] }}</h2>
            @forelse($roles as $role)
                <a class="admin-rbac-role-link {{ $selectedRole && $selectedRole['id'] === $role['id'] ? 'active' : '' }}"
                    href="{{ $siteContextService->url('/admin/roles', ['role' => $role['id'], 'lang' => $language]) }}">
                    <span>{{ $role['label'] }}</span>
                    <small>{{ count($role['permissions']) }} {{ $english ? 'permissions' : 'صلاحية' }}</small>
                </a>
            @empty
                <p class="admin-rbac-empty">{{ $t['empty_roles'] }}</p>
            @endforelse
        </aside>

        <div class="admin-rbac-main">
            @if($selectedRole)
                <article class="admin-rbac-panel">
                    <div class="admin-rbac-card-heading">
                        <div>
                            <h2>{{ $selectedRole['label'] }}</h2>
                            <code dir="ltr">{{ $selectedRole['name'] }}</code>
                        </div>
                        @if($selectedRole['is_super'])
                            <span class="admin-rbac-protected">{{ $t['root'] }}</span>
                        @endif
                    </div>
                    @if($selectedRole['is_super'])
                        <p class="admin-rbac-help">{{ $t['super_note'] }}</p>
                    @elseif($canUpdateRole)
                        <form method="post" action="{{ $siteContextService->url('/admin/actions/role/update', ['lang' => $language]) }}">
                            {!! $adminToolsService->adminTokenForm('role_update') !!}
                            <input type="hidden" name="role_id" value="{{ $selectedRole['id'] }}">
                            <div class="admin-rbac-name-fields">
                                <label>{{ $t['name_ar'] }}
                                    <input type="text" name="name_ar" maxlength="100" required
                                        value="{{ $selectedRole['label_ar'] }}">
                                </label>
                                <label>{{ $t['name_en'] }}
                                    <input type="text" name="name_en" maxlength="100" required
                                        value="{{ $selectedRole['label_en'] }}" dir="ltr">
                                </label>
                            </div>
                            @foreach(['page' => $t['pages'], 'action' => $t['actions']] as $kind => $heading)
                                <details class="admin-rbac-permission-group" open>
                                    <summary>{{ $heading }}
                                        <span>{{ count(array_filter($permissions, fn ($permission) => $permission['kind'] === $kind)) }}</span>
                                    </summary>
                                    <div class="admin-rbac-permission-list">
                                        @foreach($permissions as $permission)
                                            @if($permission['kind'] === $kind)
                                                <label class="admin-rbac-check">
                                                    <input type="checkbox" name="permissions[]"
                                                        value="{{ $permission['name'] }}"
                                                        @checked(in_array($permission['name'], $selectedRole['permissions'], true))>
                                                    <span>{{ $permission['label'] }}</span>
                                                    <code dir="ltr">{{ $permission['name'] }}</code>
                                                </label>
                                            @endif
                                        @endforeach
                                    </div>
                                </details>
                            @endforeach
                            <div class="admin-rbac-form-actions">
                                <button type="submit" class="btn">{{ $t['save'] }}</button>
                            </div>
                        </form>
                        @if($isRoot && $canDeleteRole)
                            <form method="post" action="{{ $siteContextService->url('/admin/actions/role/delete', ['lang' => $language]) }}" class="admin-rbac-delete"
                                data-confirm-delete="{{ $selectedRole['label'] }}">
                                {!! $adminToolsService->adminTokenForm('role_delete') !!}
                                <input type="hidden" name="role_id" value="{{ $selectedRole['id'] }}">
                                <button type="submit" class="btn btn-secondary">{{ $t['delete'] }}</button>
                            </form>
                        @endif
                    @else
                        <p class="admin-rbac-help">{{ $t['permissions'] }}: {{ count($selectedRole['permissions']) }}</p>
                    @endif
                </article>
            @endif

            @if($canCreateRole)
            <article class="admin-rbac-panel">
                <h2>{{ $t['new_role'] }}</h2>
                <form method="post" action="{{ $siteContextService->url('/admin/actions/role/create', ['lang' => $language]) }}">
                    {!! $adminToolsService->adminTokenForm('role_create') !!}
                    <div class="admin-rbac-name-fields admin-rbac-create-fields">
                        <label>{{ $t['role_key'] }}
                            <input type="text" name="name" pattern="[a-z][a-z0-9_-]{1,63}" maxlength="64"
                                required placeholder="customer_support" dir="ltr">
                        </label>
                        <label>{{ $t['name_ar'] }}<input type="text" name="name_ar" maxlength="100" required></label>
                        <label>{{ $t['name_en'] }}<input type="text" name="name_en" maxlength="100" required dir="ltr"></label>
                    </div>
                    <details class="admin-rbac-permission-group">
                        <summary>{{ $t['permissions'] }} <span>{{ count($permissions) }}</span></summary>
                        <div class="admin-rbac-permission-list">
                            @foreach($permissions as $permission)
                                <label class="admin-rbac-check">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission['name'] }}">
                                    <span>{{ $permission['label'] }}</span>
                                    <code dir="ltr">{{ $permission['name'] }}</code>
                                </label>
                            @endforeach
                        </div>
                    </details>
                    <div class="admin-rbac-form-actions"><button type="submit" class="btn">{{ $t['create'] }}</button></div>
                </form>
            </article>
            @endif

            @if($canAssignRole)
            <article class="admin-rbac-panel">
                <h2>{{ $t['assign'] }}</h2>
                @forelse($staff as $person)
                    <form method="post" action="{{ $siteContextService->url('/admin/actions/role/assign', ['lang' => $language]) }}" class="admin-rbac-assignment">
                        {!! $adminToolsService->adminTokenForm('role_assign') !!}
                        <input type="hidden" name="staff_id" value="{{ $person['id'] }}">
                        <div class="admin-rbac-person"><strong>{{ $person['name'] }}</strong><small>{{ $person['email'] }}</small></div>
                        <label>
                            <span class="visually-hidden">{{ $t['role'] }}</span>
                            <select name="role_id" required>
                                @foreach($roles as $role)
                                    @continue($role['is_super'] && !$isRoot)
                                    <option value="{{ $role['id'] }}" @selected(in_array($role['id'], $person['role_ids'], true))>
                                        {{ $role['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="btn">{{ $t['assign_button'] }}</button>
                    </form>
                @empty
                    <p class="admin-rbac-empty">{{ $t['empty_staff'] }}</p>
                @endforelse
            </article>
            @endif
        </div>
    </div>
</section>
