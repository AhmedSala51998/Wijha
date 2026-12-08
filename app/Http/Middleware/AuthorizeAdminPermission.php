<?php

namespace App\Http\Middleware;

use App\Services\AdminPermissionCatalogService;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Closure;

final class AuthorizeAdminPermission
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Gate $gate,
        private readonly AdminPermissionCatalogService $catalog,
        private readonly Response $response,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $permission = $this->catalog->routePermission($request->route()?->getName());
        if ($permission === null) {
            if ($request->route()?->getName() !== 'admin.action.payment_method') {
                return $next($request);
            }

            $operation = match ((string) $request->input('operation', '')) {
                'add' => 'create',
                'update' => 'update',
                'remove' => 'delete',
                default => 'invalid',
            };
            $permission = 'admin.actions.payment_method.'.$operation;
        }

        $staff = $this->auth->guard('admin')->user();
        if (! $staff || ! $this->gate->forUser($staff)->allows('admin-permission', $permission)) {
            $this->response->setStatusCode(403);
            throw new HttpResponseException($this->response->setContent(
                app(\App\Services\SiteContextService::class)->currentLanguage() === 'en'
                    ? 'You do not have permission to perform this action.'
                    : 'ليس لديك صلاحية لفتح هذه الصفحة أو تنفيذ هذا الإجراء.'
            ));
        }

        return $next($request);
    }
}
