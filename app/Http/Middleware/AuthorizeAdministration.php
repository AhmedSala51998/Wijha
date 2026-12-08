<?php

namespace App\Http\Middleware;

use App\Services\AdminAccessService;
use App\Services\PortalInitializerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeAdministration
{
    public function __construct(
        private readonly PortalInitializerService $startup,
        private readonly AdminAccessService $access,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->startup->initialize();
        $this->access->ready();

        if ($request->routeIs('admin.action.*') || $request->routeIs('portal.session')) {
            $this->access->authorizeWrite();
        } else {
            $this->access->loginPage();
        }

        return $next($request);
    }
}
