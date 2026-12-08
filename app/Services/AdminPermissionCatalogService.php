<?php

namespace App\Services;

use App\Models\AdminStaff;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Scoped]
final class AdminPermissionCatalogService
{
    public function __construct(private readonly Router $router) {}

    public function definitions(): array
    {
        $definitions = [];
        foreach ($this->router->getRoutes() as $route) {
            $routeName = $route->getName();
            if (! is_string($routeName) || ! str_starts_with($routeName, 'admin.')) {
                continue;
            }

            $isAction = str_starts_with($routeName, 'admin.action.');
            $suffix = $isAction
                ? substr($routeName, strlen('admin.action.'))
                : substr($routeName, strlen('admin.'));
            $name = $isAction
                ? 'admin.actions.'.$suffix.'.execute'
                : 'admin.pages.'.$suffix.'.view';
            $target = str_replace(['_', '.'], ' ', $suffix);
            if ($routeName === 'admin.action.payment_method') {
                $name = null;
            }
            $pageLabelsAr = [
                'dashboard' => 'لوحة التحكم', 'accounting' => 'المحاسبة', 'bookings' => 'الحجوزات',
                'hotels' => 'الفنادق', 'offers' => 'العروض', 'statistics' => 'الإحصائيات',
                'reports' => 'التقارير', 'users' => 'العملاء', 'airlines' => 'شركات الطيران',
                'staff' => 'الموظفون', 'audit' => 'سجل التعديلات', 'content' => 'محتوى الموقع',
                'slides' => 'الشرائح', 'faq' => 'الأسئلة الشائعة', 'services' => 'الخدمات',
                'calendar' => 'تقويم الرحلات', 'pricing' => 'التسعير', 'payments' => 'طرق الدفع',
                'roles' => 'الأدوار والصلاحيات', 'other' => 'إدارة النظام',
            ];
            if ($name !== null) {
                $definitions[$name] = [
                    'name' => $name,
                    'kind' => $isAction ? 'action' : 'page',
                    'target' => $target,
                    'label_ar' => $isAction ? 'تنفيذ: '.$this->arabicTarget($suffix)
                        : 'عرض: '.($pageLabelsAr[$suffix] ?? $target),
                    'label_en' => $isAction ? 'Run: '.$target : 'View: '.$target,
                ];
            }

            if ($routeName === 'admin.action.payment_method') {
                foreach ([
                    'create' => ['إضافة طريقة دفع', 'Add payment method'],
                    'update' => ['تعديل طريقة دفع', 'Edit payment method'],
                    'delete' => ['حذف طريقة دفع', 'Delete payment method'],
                ] as $operation => [$labelAr, $labelEn]) {
                    $permissionName = 'admin.actions.payment_method.'.$operation;
                    $definitions[$permissionName] = [
                        'name' => $permissionName,
                        'kind' => 'action',
                        'target' => 'payment method '.$operation,
                        'label_ar' => $labelAr,
                        'label_en' => $labelEn,
                    ];
                }
            }

            if ($isAction && str_starts_with($suffix, 'accounting_')) {
                $operationName = 'admin.operations.'.$suffix.'.execute';
                $definitions[$operationName] = [
                    'name' => $operationName,
                    'kind' => 'action',
                    'target' => $target.' operation',
                    'label_ar' => 'عملية محاسبية: '.$this->arabicTarget($suffix),
                    'label_en' => 'Accounting operation: '.$target,
                ];
            }
        }

        ksort($definitions);

        return array_values($definitions);
    }

    public function routePermission(?string $routeName): ?string
    {
        if (! is_string($routeName) || ! str_starts_with($routeName, 'admin.')) {
            return null;
        }

        if (str_starts_with($routeName, 'admin.action.')) {
            if ($routeName === 'admin.action.payment_method') {
                return null;
            }
            return 'admin.actions.'.substr($routeName, strlen('admin.action.')).'.execute';
        }

        return 'admin.pages.'.substr($routeName, strlen('admin.')).'.view';
    }

    public function synchronize(): array
    {
        $definitions = $this->definitions();
        $catalogChanged = false;
        foreach ($definitions as $definition) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'admin'],
                ['created_at' => now(), 'updated_at' => now()],
            );
            $catalogChanged = $catalogChanged || $permission->wasRecentlyCreated;
        }

        $this->synchronizeLegacyStaff($definitions);
        if ($catalogChanged) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $definitions;
    }

    private function synchronizeLegacyStaff(array $definitions): void
    {
        $permissions = array_column($definitions, 'name');
        $rolePermissions = [
            'bookings' => array_filter($permissions, static fn (string $name): bool =>
                in_array($name, [
                    'admin.pages.dashboard.view',
                    'admin.pages.bookings.view',
                    'admin.pages.users.view',
                    'admin.actions.booking.execute',
                ], true)),
            'catalog' => array_filter($permissions, static fn (string $name): bool =>
                preg_match('/^admin\.(?:pages\.(offers|calendar|hotels|airlines|pricing)|actions\.(offer|schedule|hotel|airline|pricing))\./', $name) === 1),
            'accounting' => array_filter($permissions, static fn (string $name): bool =>
                str_starts_with($name, 'admin.pages.accounting.')
                    || str_starts_with($name, 'admin.actions.accounting_')
                    || str_starts_with($name, 'admin.operations.accounting_')),
            'viewer' => array_filter($permissions, static fn (string $name): bool => in_array($name, [
                'admin.pages.dashboard.view',
                'admin.pages.bookings.view',
                'admin.pages.users.view',
                'admin.pages.offers.view',
            ], true)),
        ];

        foreach ($rolePermissions as $legacyRole => $grants) {
            $role = Role::query()->firstOrCreate(
                ['name' => $legacyRole, 'guard_name' => 'admin'],
                ['created_at' => now(), 'updated_at' => now()],
            );
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(Permission::query()
                    ->where('guard_name', 'admin')
                    ->whereIn('name', array_values($grants))
                    ->get());
            }
        }

        $legacyMigrationKey = 'legacy_admin_staff_roles_v1';
        $needsLegacyMigration = ! DB::table('admin_permission_setup')
            ->where('setup_key', $legacyMigrationKey)
            ->exists();
        if ($needsLegacyMigration) {
            foreach (AdminStaff::query()->where('role', '!=', 'manager')->get() as $staff) {
                if ($staff->roles()->exists()) {
                    continue;
                }

                $legacyRole = (string) $staff->getAttribute('role');
                if (isset($rolePermissions[$legacyRole])) {
                    $staff->assignRole($legacyRole);
                }
            }
        }

        $superAdmin = Role::query()->firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'admin'],
            ['created_at' => now(), 'updated_at' => now()],
        );
        $allPermissions = Permission::query()->where('guard_name', 'admin')->get();
        $currentPermissions = $superAdmin->permissions->pluck('name')->sort()->values()->all();
        $expectedPermissions = $allPermissions->pluck('name')->sort()->values()->all();
        if ($currentPermissions !== $expectedPermissions) {
            $superAdmin->syncPermissions($allPermissions);
        }

        foreach ([
            'bookings' => ['إدارة الحجوزات', 'Bookings manager'],
            'catalog' => ['إدارة المحتوى والعروض', 'Catalog manager'],
            'accounting' => ['إدارة المحاسبة', 'Accounting manager'],
            'viewer' => ['مشاهدة محدودة', 'Limited viewer'],
            'super-admin' => ['مدير أعلى', 'Super administrator'],
        ] as $roleName => [$nameAr, $nameEn]) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'admin')->first();
            if ($role) {
                DB::table('admin_role_labels')->insertOrIgnore([
                    ['role_id' => $role->id, 'name_ar' => $nameAr, 'name_en' => $nameEn],
                ]);
            }
        }

        if ($needsLegacyMigration) {
            DB::table('admin_permission_setup')->insertOrIgnore([
                ['setup_key' => $legacyMigrationKey, 'completed_at' => now()],
            ]);
        }

    }

    private function arabicTarget(string $target): string
    {
        $words = [
            'accounting' => 'المحاسبة', 'bankrec' => 'التسوية البنكية', 'adjust' => 'تعديل',
            'complete' => 'إكمال', 'create' => 'إنشاء', 'delete' => 'حذف', 'import' => 'استيراد',
            'line' => 'سطر', 'match' => 'مطابقة', 'reopen' => 'إعادة فتح', 'unmatch' => 'إلغاء المطابقة',
            'update' => 'تحديث', 'commission' => 'العمولات', 'rule' => 'قاعدة', 'completion' => 'إقفال الفترة',
            'asset' => 'الأصول', 'depreciate' => 'الإهلاك', 'employee' => 'الموظف', 'fx' => 'العملات',
            'revalue' => 'إعادة التقييم', 'opening' => 'الافتتاحي', 'balance' => 'الرصيد', 'payroll' => 'الرواتب',
            'payment' => 'الدفعات', 'control' => 'الرقابة', 'currency' => 'العملة', 'period' => 'الفترة',
            'reverse' => 'عكس القيد', 'settlement' => 'التسوية', 'invoice' => 'الفواتير', 'journal' => 'القيود',
            'account' => 'الحساب', 'cost' => 'التكلفة', 'center' => 'المركز', 'expense' => 'المصروفات',
            'receipt' => 'المقبوضات', 'bank' => 'البنك',
            'settings' => 'الإعدادات', 'method' => 'طريقة دفع', 'payment' => 'الدفع',
            'role' => 'دور', 'roles' => 'الأدوار', 'assign' => 'إسناد', 'assignment' => 'إسناد',
            'staff' => 'الموظفين', 'offer' => 'العرض', 'hotel' => 'الفندق', 'services' => 'الخدمات',
            'content' => 'المحتوى', 'faq' => 'الأسئلة الشائعة', 'slide' => 'الشريحة',
            'airline' => 'شركة الطيران', 'schedule' => 'الجدول', 'pricing' => 'التسعير',
        ];

        return implode(' · ', array_map(static fn (string $word): string => $words[$word] ?? $word,
            explode('_', $target)));
    }
}
