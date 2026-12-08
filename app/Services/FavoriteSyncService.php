<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class FavoriteSyncService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
    ) {}

    public function favoriteState(): Response
    {
        $this->response->headers->set('Content-Type', 'application/json; charset=UTF-8');
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $u = $this->travelBookingService->user();
        if (! $u) {
            if ($this->request->method() === 'POST') {
                $this->response->setStatusCode(401);
            }
            $this->response->setContent(json_encode(['authenticated' => false, 'ids' => []]));

            return $this->response;
        }
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            $ids = $this->request->post('ids') ?? [];
            if (! is_array($ids) || count($ids) > 200) {
                throw new \DomainException('قائمة المفضلة غير صالحة.');
            }
            foreach (array_unique(array_filter($ids, 'is_scalar')) as $id) {
                if (! is_scalar($id) || ! ctype_digit((string) $id)
                    || ! $this->travelBookingService->offer((int) $id)) {
                    continue;
                }
                $this->connection->table('user_favorites')
                    ->insertOrIgnore([
                        'user_id' => $u['id'],
                        'offer_id' => (int) $id,
                    ]);
            }
        }

        $q = $this->connection->table('user_favorites as f')
            ->join('offers as o', 'o.id', '=', 'f.offer_id')
            ->select('f.offer_id')
            ->where('f.user_id', $u['id'])
            ->where('o.active', 1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $this->response->setContent(json_encode(
            [
                'authenticated' => true,
                'ids' => array_map('intval', $q->map(static fn (array $row) => array_values($row)[0])->all()),
                'csrf' => $this->siteContextService->csrf(),
            ],
            JSON_THROW_ON_ERROR
        ));

        return $this->response;
    }
}
