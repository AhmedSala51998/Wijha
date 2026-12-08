<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminChangeStatusService;
use App\Services\AdminPageService;
use App\Services\AdminPricingService;
use App\Services\AdminToolsService;
use App\Services\AdminWriteService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class CatalogController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function airlines(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('airlines', $section->airlines(...));
    }

    public function calendar(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('calendar', $section->calendar(...));
    }

    public function offers(AdminPageService $section): Response
    {
        return $this->pages->show('offers', fn () => $section->offers());
    }

    public function pricing(AdminPricingService $section): Response
    {
        return $this->pages->show('pricing', fn () => $section->adminPricingRender());
    }

    public function saveAirline(AdminToolsService $access): never
    {
        $access->adminRequire($access->adminActionPermission('airline'));
        $access->saveAirline();
    }

    public function saveSchedule(AdminToolsService $access): never
    {
        $access->adminRequire($access->adminActionPermission('schedule'));
        $access->saveSchedule();
    }

    public function saveOffer(
        AdminToolsService $access,
        TravelBookingService $travel,
        AdminWriteService $service,
    ): Response {
        $access->adminRequire($access->adminActionPermission('offer'));
        $service->offer();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }

    public function savePricing(
        AdminToolsService $access,
        TravelBookingService $travel,
        AdminPricingService $service,
    ): Response {
        $access->adminRequire('pricing');
        $service->adminPricingSave();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }
}
