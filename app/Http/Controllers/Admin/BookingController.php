<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminChangeStatusService;
use App\Services\AdminPageService;
use App\Services\AdminToolsService;
use App\Services\AdminWriteService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class BookingController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function bookings(AdminChangeStatusService $section): Response
    {
        return $this->pages->show('bookings', $section->bookings(...));
    }

    public function saveBooking(
        AdminToolsService $access,
        TravelBookingService $travel,
        AdminWriteService $service,
    ): Response {
        $access->adminRequire($access->adminActionPermission('booking'));
        $service->booking();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }
}
