<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;

#[Scoped]
final class AddDemoConnectionsService
{
    public function __construct(
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
    ) {}

    public function addDemoConnections(): int
    {
        $connection = $this->connection;
        $key = 'wijha-connections-'
            .substr(
                hash('sha256', (string) (array_values($connection->query()
                    ->selectRaw('DATABASE()')
                    ->get()
                    ->map(static fn (object $row): array => (array) $row)
                    ->first(null, []))[0] ?? false)),
                0,
                24
            );

        $lock = $connection->query()
            ->selectRaw('GET_LOCK(?,5)', [$key])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((int) (array_values($lock->first(null, []))[0] ?? false) !== 1) {
            throw new \DomainException('حاول إضافة الرحلات مرة أخرى.');
        }
        try {
            $connection->beginTransaction();
            $count = 0;

            foreach (json_decode(
                file_get_contents(base_path('data/connection-demos.json')),
                true,
                512,
                JSON_THROW_ON_ERROR
            ) as $row) {
                $check = $connection->table('offers')
                    ->select('id')
                    ->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(flight_details,\'$.demo_key\'))=?', [$row['flight_details']['demo_key']])
                    ->limit(1)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                if ((array_values($check->first(null, []))[0] ?? false)) {
                    continue;
                }
                $insert = $connection->table('offers')
                    ->insert([
                        'kind' => 'flight',
                        'title' => $row['title'],
                        'city_from' => $row['city_from'],
                        'city_to' => $row['city_to'],
                        'description' => $row['description'],
                        'image_url' => $row['image_url'],
                        'price' => $row['price'],
                        'aircraft_label' => $row['aircraft_label'],
                        'seat_capacity' => $row['seat_capacity'],
                        'active' => 1,
                        'flight_details' => json_encode($row['flight_details'], JSON_UNESCAPED_UNICODE |
                            JSON_THROW_ON_ERROR),
                    ]);
                $count++;
            }
            if (! empty($this->session->get('portal.admin'))) {
                $this->adminToolsService->adminAudit('demo_connections', 'offers', (string) $count);
            }
            $connection->commit();

            return $count;
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        } finally {

            $release = $connection->query()
                ->selectRaw('RELEASE_LOCK(?)', [$key])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
        }
    }
}
