<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\TravelHotelsService;
use Illuminate\Http\Response;

final class HotelController extends Controller
{
    public function __construct(private readonly Response $response) {}

    public function mixedHotel(TravelHotelsService $service): Response
    {
        $service->mixedHotel();

        return $this->response;
    }

    public function hotelReview(TravelHotelsService $service): Response
    {
        $service->hotelReview();

        return $this->response;
    }
}
