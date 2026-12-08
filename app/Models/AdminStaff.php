<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Traits\HasRoles;

final class AdminStaff extends Authenticatable
{
    use HasRoles;

    protected $table = 'admin_staff';

    protected string $guard_name = 'admin';

    public $timestamps = false;

    protected $hidden = ['password_hash'];

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = null;

    public function mayAccess(string $permission): bool
    {
        if ($this->isRootAdministrator()) {
            return true;
        }

        if (str_starts_with($permission, 'admin.')) {
            if (! Schema::hasTable('permissions')) {
                return $this->legacyAccess($permission);
            }

            try {
                return $this->hasPermissionTo($permission, 'admin');
            } catch (\Throwable) {
                return false;
            }
        }

        if (Schema::hasTable('permissions')) {
            try {
                if ($this->hasPermissionTo($permission, 'admin')) {
                    return true;
                }
            } catch (\Throwable) {
                // Older service calls are bridged to the new route permissions below.
            }
            foreach ($this->spatiePermissionAliases($permission) as $alias) {
                try {
                    if ($this->hasPermissionTo($alias, 'admin')) {
                        return true;
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            return false;
        }

        return $this->legacyAccess($permission);
    }

    public function isRootAdministrator(): bool
    {
        if ((int) ($this->getAttribute('id') ?? 0) === 0 || $this->getAttribute('role') === 'manager') {
            return true;
        }

        try {
            return $this->hasRole('super-admin', 'admin');
        } catch (\Throwable) {
            return false;
        }
    }

    private function legacyAccess(string $permission): bool
    {
        if (str_starts_with($permission, 'admin.pages.')) {
            $permission = str_replace('admin.pages.', '', $permission);
            $permission = str_replace('.view', '', $permission);
            $permission = match ($permission) {
                'airlines' => 'airline',
                'calendar' => 'schedule',
                'reports', 'statistics' => 'bookings',
                default => $permission,
            };
        } elseif (str_starts_with($permission, 'admin.actions.')) {
            $permission = str_replace(['admin.actions.', '.execute'], '', $permission);
            $permission = match ($permission) {
                'offer' => 'offers',
                'accounting_account', 'accounting_account_update' => 'accounting',
                default => $permission,
            };
        }

        return in_array($permission, match ($this->role) {
            'bookings' => ['dashboard', 'bookings', 'users', 'booking'],
            'catalog' => ['dashboard', 'offers', 'schedule', 'airline', 'pricing', 'hotels'],
            'accounting' => ['accounting'],
            'viewer' => ['dashboard', 'bookings', 'users', 'offers'],
            default => [],
        }, true);
    }

    private function spatiePermissionAliases(string $permission): array
    {
        if (str_starts_with($permission, 'accounting_')) {
            return ['admin.operations.'.$permission.'.execute'];
        }

        $map = [
            'dashboard' => ['admin.pages.dashboard.view'],
            'bookings' => ['admin.pages.bookings.view'],
            'booking' => ['admin.actions.booking.execute'],
            'users' => ['admin.pages.users.view'],
            'offers' => ['admin.pages.offers.view', 'admin.actions.offer.execute'],
            'schedule' => ['admin.pages.calendar.view', 'admin.actions.schedule.execute'],
            'calendar' => ['admin.pages.calendar.view', 'admin.actions.schedule.execute'],
            'airline' => ['admin.pages.airlines.view', 'admin.actions.airline.execute'],
            'hotels' => ['admin.pages.hotels.view', 'admin.actions.hotel.execute'],
            'hotel' => ['admin.pages.hotels.view', 'admin.actions.hotel.execute'],
            'pricing' => ['admin.pages.pricing.view', 'admin.actions.pricing.execute'],
            'accounting' => ['admin.pages.accounting.view'],
            'payment_methods.view' => ['admin.pages.payments.view'],
            'payment_methods.manage' => [
                'admin.actions.payment_method.create',
                'admin.actions.payment_method.update',
                'admin.actions.payment_method.delete',
            ],
            'staff' => ['admin.pages.staff.view', 'admin.actions.staff.execute'],
            'content' => ['admin.pages.content.view', 'admin.actions.content.execute'],
            'slides' => ['admin.pages.slides.view', 'admin.actions.slide.execute'],
            'faq' => ['admin.pages.faq.view', 'admin.actions.faq.execute'],
            'reports' => ['admin.pages.reports.view'],
            'statistics' => ['admin.pages.statistics.view'],
            'audit' => ['admin.pages.audit.view'],
            'services' => ['admin.pages.services.view', 'admin.actions.services.execute'],
        ];

        return $map[$permission] ?? [];
    }
}
