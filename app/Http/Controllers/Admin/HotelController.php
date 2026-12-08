<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminHotelsService;
use App\Services\AdminPageService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class HotelController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminPageService $pages,
    ) {}

    public function hotels(AdminHotelsService $section): Response
    {
        return $this->pages->show('hotels', fn () => $section->adminHotelRender());
    }

    public function saveHotel(
        TravelBookingService $travel,
        AdminHotelsService $service,
    ): Response {
        $service->adminHotelSave();
        $travel->redirect('/admin/dashboard');

        return $this->response;
    }
}
