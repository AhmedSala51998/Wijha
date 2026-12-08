<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminBookingServices;
use App\Services\AdminPageService;
use App\Services\SiteContextService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class ServiceController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function services(AdminBookingServices $section): Response
    {
        return $this->pages->show('services', fn () => $section->adminServicesRender());
    }

    public function saveSupportReply(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->supportReply(), $travel, $context);
    }

    public function decideBookingService(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->decideBookingService(), $travel, $context);
    }

    public function savePricingSettings(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->savePricingSettings(), $travel, $context);
    }

    public function saveCurrency(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->saveCurrency(), $travel, $context);
    }

    public function savePromo(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->savePromo(), $travel, $context);
    }

    public function moderateReview(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->moderateReview(), $travel, $context);
    }

    public function retryNotification(
        AdminBookingServices $actions,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        return $this->runServiceOperation(fn () => $actions->retryNotification(), $travel, $context);
    }

    private function runServiceOperation(
        callable $operation,
        TravelBookingService $travel,
        SiteContextService $context,
    ): Response {
        try {
            $operation();
        } catch (\DomainException $error) {
            $context->flash($error->getMessage());
            $travel->redirect('/admin/services');
        }

        $travel->redirect('/admin/services');
        return $this->response;
    }
}
