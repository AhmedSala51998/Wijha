<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminPageService;
use App\Services\AdminRolesService;
use App\Services\SiteContextService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class RolesController extends Controller
{
    public function index(AdminPageService $pages, AdminRolesService $roles): Response
    {
        return $pages->show('roles', fn () => $roles->render());
    }

    public function createRole(AdminRolesService $roles, TravelBookingService $travel, SiteContextService $context, Response $response): Response
    {
        $roles->createRole();
        $travel->redirect($context->url('/admin/roles', ['lang' => $context->currentLanguage()]));

        return $response;
    }

    public function updateRole(AdminRolesService $roles, TravelBookingService $travel, SiteContextService $context, Response $response): Response
    {
        $roles->updateRole();
        $travel->redirect($context->url('/admin/roles', ['lang' => $context->currentLanguage()]));

        return $response;
    }

    public function deleteRole(AdminRolesService $roles, TravelBookingService $travel, SiteContextService $context, Response $response): Response
    {
        $roles->deleteRole();
        $travel->redirect($context->url('/admin/roles', ['lang' => $context->currentLanguage()]));

        return $response;
    }

    public function assignRole(AdminRolesService $roles, TravelBookingService $travel, SiteContextService $context, Response $response): Response
    {
        $roles->assignRole();
        $travel->redirect($context->url('/admin/roles', ['lang' => $context->currentLanguage()]));

        return $response;
    }
}
