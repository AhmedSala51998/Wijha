<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\BookingDocumentsService;
use Illuminate\Http\Response;

final class DocumentController extends Controller
{
    public function confirmation(BookingDocumentsService $service): Response
    {
        return $service->showConfirmation();
    }

    public function travelDocument(BookingDocumentsService $service): Response
    {
        return $service->showTravelDocument();
    }
}
