<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SitePagesService;
use Illuminate\Http\Response;

final class SiteController extends Controller
{
    public function home(SitePagesService $service): Response
    {
        return $service->showHome();
    }

    public function guide(SitePagesService $service): Response
    {
        return $service->showGuide();
    }

    public function missing(SitePagesService $service): Response
    {
        return $service->showMissing();
    }
}
