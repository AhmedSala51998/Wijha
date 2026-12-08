<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminChangeStatusService;
use App\Services\AdminPageService;
use App\Services\AdminToolsService;
use Illuminate\Http\Response;

final class StaffController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function users(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('users', $section->users(...));
    }

    public function staff(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('staff', $section->staff(...));
    }

    public function saveStaff(AdminToolsService $access): never
    {
        $access->adminRequire($access->adminActionPermission('staff'));
        $access->saveStaff();
    }
}
