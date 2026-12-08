<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\HotelCitiesService;
use App\Services\HotelLocationResolveService;
use App\Services\PortalInitializerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ResourceController extends Controller
{
    public function cities(PortalInitializerService $startup, HotelCitiesService $cities): Response
    {
        $startup->initialize();

        return $cities->search();
    }

    public function location(HotelLocationResolveService $locations): Response
    {
        return $locations->resolve();
    }

    public function image(Request $request): BinaryFileResponse
    {
        $image = $request->query('image');
        abort_unless(
            in_array(
                $image,
                ['hero-alula.jpg', 'hero-amalfi.jpg', 'hero-kyoto.jpg'],
                true
            ),
            404
        );

        return response()->file(
            public_path('assets/'.$image),
            [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'public, max-age=604800, immutable',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
