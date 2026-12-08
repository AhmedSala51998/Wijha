<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class HotelCitiesService
{
    public function __construct(
        private readonly Response $response,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
    ) {}

    public function search(): Response
    {
        $this->response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $this->response->headers->set('Cache-Control', 'private, max-age=3600');
        $query = mb_strtolower(trim(substr((string) ($this->request->query('q') ?? ''), 0, 100)));
        $cities = json_decode(file_get_contents(public_path('assets/hotel-cities.json')), true);
        $result = [];
        foreach ($cities as $city) {
            $names = [$city['name'], $city['ascii'], ...$city['ar']];
            $match = $query === ''
                || str_contains(mb_strtolower(implode(' ', $names).' '.$city['country']), $query);
            if (! $match) {
                continue;
            }
            $name = $this->siteContextService->currentLanguage() === 'ar' && $city['ar'] ? $city['ar'][0] :
                $city['name'];
            $result[] = [
                'id' => $city['id'],
                'name' => $name,
                'english' => $city['name'],
                'country' => $city['country'],
            ];
            if (count($result) >= 40) {
                break;
            }
        }
        $this->response->setContent(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $this->response;
    }
}
