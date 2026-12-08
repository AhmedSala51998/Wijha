<?php

namespace App\Services;

use App\Models\AdminStaff;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Scoped]
final class AdminRolesService
{
    public function __construct(
        private readonly AdminPermissionCatalogService $catalog,
        private readonly ConnectionInterface $connection,
        private readonly AuthFactory $auth,
        private readonly Request $request,
        private readonly SiteContextService $siteContextService,
        private readonly AdminToolsService $adminToolsService,
        private readonly ViewFactory $views,
    ) {}

    public function render(): array
    {
        $definitions = $this->catalog->synchronize();
        $language = $this->siteContextService->currentLanguage();
        $labels = $this->connection->table('admin_role_labels')
            ->get()->keyBy('role_id');
        $roles = Role::query()->where('guard_name', 'admin')->with('permissions')->orderBy('name')->get()
            ->map(static function (Role $role) use ($labels, $language): array {
                $label = $labels->get($role->id);

                return [
                    'id' => (int) $role->id,
                    'name' => (string) $role->name,
                    'label' => (string) ($label?->{'name_'.$language} ?: $role->name),
                    'label_ar' => (string) ($label?->name_ar ?: $role->name),
                    'label_en' => (string) ($label?->name_en ?: $role->name),
                    'is_super' => $role->name === 'super-admin',
                    'permissions' => $role->permissions->pluck('name')->all(),
                ];
            })->all();
        $staff = AdminStaff::query()->where('active', 1)->where('role', '!=', 'manager')
            ->orderBy('name')->get(['id', 'name', 'email'])->map(function (AdminStaff $person) use ($language): array {
                return [
                    'id' => (int) $person->id,
                    'name' => (string) $person->name,
                    'email' => (string) $person->email,
                    'role_ids' => $person->roles()->pluck('roles.id')->map(static fn ($id): int => (int) $id)->all(),
                ];
            })->all();
        $selectedId = $this->siteContextService->queryId('roles', 'role');
        $selected = collect($roles)->firstWhere('id', $selectedId) ?? ($roles[0] ?? null);
        $permissionRows = array_map(static function (array $definition) use ($language): array {
            $definition['label'] = $definition['label_'.$language];

            return $definition;
        }, $definitions);

        return [$this->views->make('admin.roles.screen', [
            'roles' => $roles,
            'selectedRole' => $selected,
            'permissions' => $permissionRows,
            'staff' => $staff,
            'language' => $language,
            'isRoot' => $this->actor()->isRootAdministrator(),
            'siteContextService' => $this->siteContextService,
            'adminToolsService' => $this->adminToolsService,
            'canCreateRole' => $this->adminToolsService->adminCan('admin.actions.role_create.execute'),
            'canUpdateRole' => $this->adminToolsService->adminCan('admin.actions.role_update.execute'),
            'canDeleteRole' => $this->adminToolsService->adminCan('admin.actions.role_delete.execute'),
            'canAssignRole' => $this->adminToolsService->adminCan('admin.actions.role_assign.execute'),
        ])];
    }

    public function createRole(): void
    {
        $this->attempt($this->createRoleAction(...));
    }

    private function createRoleAction(): void
    {
        $name = $this->validatedRoleName();
        [$nameAr, $nameEn] = $this->validatedLabels();
        $this->assertCanGrant($this->submittedPermissions());
        if ($name === 'super-admin' && ! $this->actor()->isRootAdministrator()) {
            throw new \DomainException($this->message('لا يمكن إنشاء دور المدير الأعلى إلا بواسطة المدير الرئيسي.',
                'Only the root administrator can create the super administrator role.'));
        }
        $role = Role::query()->firstOrCreate(
            ['name' => $name, 'guard_name' => 'admin'],
            ['created_at' => now(), 'updated_at' => now()],
        );
        if (! $role->wasRecentlyCreated) {
            throw new \DomainException($this->message('اسم الدور مستخدم بالفعل.', 'That role name is already in use.'));
        }
        $role->syncPermissions($this->permissionModels($this->submittedPermissions()));
        $this->saveLabel($role, $nameAr, $nameEn);
        $this->siteContextService->flash($this->message('تم إنشاء الدور.', 'Role created.'));
    }

    public function updateRole(): void
    {
        $this->attempt($this->updateRoleAction(...));
    }

    private function updateRoleAction(): void
    {
        $role = $this->findRole();
        if ($role->name === 'super-admin' && ! $this->actor()->isRootAdministrator()) {
            throw new \DomainException($this->message('لا يمكن تعديل دور المدير الأعلى.', 'The super administrator role is protected.'));
        }
        [$nameAr, $nameEn] = $this->validatedLabels();
        $names = $this->submittedPermissions();
        $this->assertCanGrant($names);
        $role->syncPermissions($this->permissionModels($names));
        $this->saveLabel($role, $nameAr, $nameEn);
        $this->siteContextService->flash($this->message('تم حفظ صلاحيات الدور.', 'Role permissions saved.'));
    }

    public function deleteRole(): void
    {
        $this->attempt($this->deleteRoleAction(...));
    }

    private function deleteRoleAction(): void
    {
        $role = $this->findRole();
        if ($role->name === 'super-admin') {
            throw new \DomainException($this->message('دور المدير الأعلى محمي ولا يمكن حذفه.', 'The super administrator role cannot be deleted.'));
        }
        if (! $this->actor()->isRootAdministrator()) {
            throw new \DomainException($this->message('حذف الأدوار متاح للمدير الأعلى فقط.', 'Only the root administrator can delete roles.'));
        }
        $role->delete();
        $this->siteContextService->flash($this->message('تم حذف الدور وإزالة إسناداته.', 'Role and its assignments deleted.'));
    }

    public function assignRole(): void
    {
        $this->attempt($this->assignRoleAction(...));
    }

    private function assignRoleAction(): void
    {
        $staffId = (int) ($this->request->post('staff_id') ?? 0);
        $role = $this->findRole();
        $staff = AdminStaff::query()->where('active', 1)->where('role', '!=', 'manager')->find($staffId);
        if (! $staff) {
            throw new \DomainException($this->message('الموظف غير موجود أو لا يمكن تغيير صلاحياته.', 'Staff member was not found or cannot be reassigned.'));
        }
        if ($role->name === 'super-admin' && ! $this->actor()->isRootAdministrator()) {
            throw new \DomainException($this->message('إسناد دور المدير الأعلى متاح للمدير الرئيسي فقط.', 'Only the root administrator can assign the super administrator role.'));
        }
        $this->assertCanGrant($role->permissions->pluck('name')->all());
        $staff->syncRoles([$role]);
        $this->siteContextService->flash($this->message('تم إسناد الدور للموظف.', 'Role assigned to staff member.'));
    }

    private function actor(): AdminStaff
    {
        return $this->auth->guard('admin')->user();
    }

    private function findRole(): Role
    {
        $id = (int) ($this->request->post('role_id') ?? 0);
        $role = Role::query()->where('guard_name', 'admin')->find($id);
        if (! $role) {
            throw new \DomainException($this->message('الدور غير موجود.', 'Role not found.'));
        }

        return $role;
    }

    private function validatedRoleName(): string
    {
        $name = strtolower(trim((string) ($this->request->post('name') ?? '')));
        if (! preg_match('/^[a-z][a-z0-9_-]{1,63}$/D', $name)) {
            throw new \DomainException($this->message(
                'استخدم اسمًا تقنيًا يبدأ بحرف لاتيني ويحتوي أحرفًا وأرقامًا وشرطة فقط.',
                'Use a role key beginning with a Latin letter and containing only letters, digits, or dashes.'
            ));
        }

        return $name;
    }

    private function submittedPermissions(): array
    {
        $submitted = $this->request->post('permissions', []);
        if (! is_array($submitted)) {
            return [];
        }
        $allowed = Permission::query()->where('guard_name', 'admin')->pluck('name')->all();
        $names = array_values(array_unique(array_filter($submitted, static fn ($name): bool =>
            is_string($name) && in_array($name, $allowed, true))));

        return $names;
    }

    private function permissionModels(array $names)
    {
        return Permission::query()->where('guard_name', 'admin')->whereIn('name', $names)->get();
    }

    private function assertCanGrant(array $names): void
    {
        $actor = $this->actor();
        if ($actor->isRootAdministrator()) {
            return;
        }
        foreach ($names as $name) {
            if (! $actor->hasPermissionTo($name, 'admin')) {
                throw new \DomainException($this->message(
                    'لا يمكنك منح صلاحية لا تملكها.',
                    'You cannot grant a permission you do not have.'
                ));
            }
        }
    }

    private function validatedLabels(): array
    {
        $nameAr = trim((string) ($this->request->post('name_ar') ?? ''));
        $nameEn = trim((string) ($this->request->post('name_en') ?? ''));
        if (mb_strlen($nameAr) < 2 || mb_strlen($nameAr) > 100
            || mb_strlen($nameEn) < 2 || mb_strlen($nameEn) > 100) {
            throw new \DomainException($this->message('اكتب اسم الدور بالعربية والإنجليزية.', 'Enter the role name in Arabic and English.'));
        }
        return [$nameAr, $nameEn];
    }

    private function saveLabel(Role $role, string $nameAr, string $nameEn): void
    {
        $this->connection->table('admin_role_labels')->updateOrInsert(
            ['role_id' => $role->id],
            ['name_ar' => $nameAr, 'name_en' => $nameEn],
        );
    }

    private function message(string $arabic, string $english): string
    {
        return $this->siteContextService->currentLanguage() === 'en' ? $english : $arabic;
    }

    private function attempt(callable $operation): void
    {
        try {
            $operation();
        } catch (\DomainException $error) {
            $this->siteContextService->flash($error->getMessage());
        }
    }
}
