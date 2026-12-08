<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
use Symfony\Component\HttpFoundation\Response;

final class PortalSession
{
    public function __construct(
        private readonly Repository $config,
        private readonly StartSession $sessions,
        private readonly SessionManager $manager,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('hero-image')) {
            return $next($request);
        }

        $admin = $request->is('admin/*');
        $installation = substr(hash('sha256', base_path().'|'.$request->getPort()), 0, 12);
        $name = ($admin ? 'wijha_admin_' : 'wijha_site_').$installation;
        $this->config->set('session.cookie', $name);
        $this->manager->driver()->setName($name);
        $this->config->set('session.same_site', $admin ? 'strict' : 'lax');
        $this->config->set('session.secure', $request->isSecure());

        $response = $this->sessions->handle($request, $next);
        if ($admin) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
