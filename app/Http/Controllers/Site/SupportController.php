<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SupportService;
use Illuminate\Http\Response;

final class SupportController extends Controller
{
    public function support(SupportService $service): Response
    {
        return $service->support();
    }
}
