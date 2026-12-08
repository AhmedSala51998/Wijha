<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminChangeStatusService;
use App\Services\AdminFaqRenderService;
use App\Services\AdminPageService;
use App\Services\AdminSlideRenderService;
use App\Services\AdminToolsService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class ContentController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function slides(AdminSlideRenderService $section): Response
    {
        return $this->pages->show('slides', fn () => $section->adminSlideRender());
    }

    public function content(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('content', $section->content(...));
    }

    public function faq(AdminFaqRenderService $section): Response
    {
        return $this->pages->show('faq', fn () => $section->adminFaqRender());
    }

    public function saveContent(AdminToolsService $access): never
    {
        $access->adminRequire($access->adminActionPermission('content'));
        $access->saveContent();
    }

    public function saveFaq(
        AdminToolsService $access,
        TravelBookingService $travel,
        AdminFaqRenderService $service,
    ): Response {
        $access->adminRequire('content');
        $service->adminFaqSave();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }

    public function saveSlide(
        AdminToolsService $access,
        TravelBookingService $travel,
        AdminSlideRenderService $service,
    ): Response {
        $access->adminRequire('content');
        $service->adminSlideSave();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }
}
