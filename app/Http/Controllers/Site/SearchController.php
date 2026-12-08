<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\HotelsPagesService;
use App\Services\TravelSearchService;
use Illuminate\Http\Response;

final class SearchController extends Controller
{
    public function flightResults(TravelSearchService $service): Response
    {
        return $service->showFlightResults();
    }

    public function flightPanels(TravelSearchService $service): Response
    {
        return $service->showFlightPanels();
    }

    public function flightSelect(TravelSearchService $service): Response
    {
        return $service->showFlightSelect();
    }

    public function search(TravelSearchService $service, HotelsPagesService $hotels): Response
    {
        return $hotels->searchPage() ?: $service->showSearch();
    }

    public function offer(TravelSearchService $service, HotelsPagesService $hotels): Response
    {
        return $hotels->offerPage() ?: $service->showOffer();
    }
}
