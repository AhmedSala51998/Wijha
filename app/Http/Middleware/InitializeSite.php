<?php

namespace App\Http\Middleware;

use App\Services\PortalInitializerService;
use App\Services\TravelBookingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class InitializeSite
{
    public function __construct(
        private readonly PortalInitializerService $startup,
        private readonly TravelBookingService $bookings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->startup->initialize();
        if ($request->session()->get('portal.admin')) {
            $this->bookings->redirect('/admin/dashboard');
        }

        return $next($request);
    }
}
