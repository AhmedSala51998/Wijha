<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\BookingChangeDispatchService;
use App\Services\BookingCheckoutService;
use App\Services\BookingServicesHtmlService;
use App\Services\HotelsPagesService;
use App\Services\SeatDispatchService;
use App\Services\TravelDiscountsService;
use Illuminate\Http\Response;

final class BookingController extends Controller
{
    public function __construct(private readonly Response $response) {}

    public function cancelBooking(BookingCheckoutService $service): Response
    {
        $service->showCancelBooking();

        return $this->response;
    }

    public function checkout(BookingCheckoutService $service, HotelsPagesService $hotels): Response
    {
        return $hotels->checkoutPage() ?: $service->showCheckout();
    }

    public function create(BookingCheckoutService $service, HotelsPagesService $hotels): Response
    {
        return $hotels->createBooking() ?: $service->showCreate();
    }

    public function bookingChange(BookingChangeDispatchService $service): Response
    {
        $service->bookingChange();

        return $this->response;
    }

    public function discount(TravelDiscountsService $service): Response
    {
        $service->applyDiscount();

        return $this->response;
    }

    public function seats(SeatDispatchService $service): Response
    {
        $service->seats();

        return $this->response;
    }

    public function services(BookingServicesHtmlService $service): Response
    {
        $service->services();

        return $this->response;
    }

    public function requestBookingService(BookingServicesHtmlService $service): Response
    {
        return $service->requestService();
    }

    public function acceptBookingService(BookingServicesHtmlService $service): Response
    {
        return $service->acceptService();
    }

    public function withdrawBookingService(BookingServicesHtmlService $service): Response
    {
        return $service->withdrawService();
    }
}
