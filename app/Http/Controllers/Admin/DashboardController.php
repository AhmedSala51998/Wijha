<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminChangeStatusService;
use App\Services\AdminPageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function dashboard(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('dashboard', $section->dashboard(...));
    }

    public function statistics(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('statistics', $section->statistics(...));
    }

    public function audit(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('audit', $section->audit(...));
    }

    public function reports(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('reports', $section->reports(...));
    }

    public function other(AdminChangeStatusService $section, Request $request): Response|\Illuminate\Http\RedirectResponse
    {
        $tab = (string) $request->query('tab', 'other');

        $route = match ($tab) {
            'dashboard', 'reports', 'statistics', 'audit', 'bookings',
            'users', 'calendar', 'airlines', 'content', 'staff' => 'admin.'.$tab,
            default => null,
        };
        if ($route !== null) {
            return redirect()->route($route, $request->except('tab'));
        }

        return $this->pages->show('other', $section->missing(...));
    }

    public function session(): Response
    {
        return $this->response->setContent('');
    }
}
