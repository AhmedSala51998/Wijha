<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;

#[Scoped]
final class AirlineDemoFlightsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    /** One explicitly simulated offer for each enabled carrier without an existing offer. */
    public function initializeAirlineDemoFlights(): void
    {
        $connection = $this->connection;
        $marker = 'airline_demo_coverage_v1';

        $check = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', $marker)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($check->first(null, []))[0] ?? false) !== false) {
            return;
        }
        $key = 'wijha-airline-demo-'
            .substr(
                hash('sha256', (string) (array_values($connection->query()
                    ->selectRaw('DATABASE()')
                    ->get()
                    ->map(static fn (object $row): array => (array) $row)
                    ->first(null, []))[0] ?? false)),
                0,
                20
            );

        $lock = $connection->query()
            ->selectRaw('GET_LOCK(?,5)', [$key])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((int) (array_values($lock->first(null, []))[0] ?? false) !== 1) {
            throw new \RuntimeException('تعذر تجهيز الرحلات التجريبية. حاول مجددًا.');
        }
        try {
            $check = $connection->table('site_content')
                ->select('content_value')
                ->where('content_key', $marker)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($check->first(null, []))[0] ?? false) !== false) {
                return;
            }
            $used = [];
            foreach ($connection->table('offers')
                ->select('flight_details')
                ->where('kind', 'flight')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $offer) {
                $meta = json_decode($offer['flight_details'] ?? '', true) ?: [];
                if (! empty($meta['airline'])) {
                    $used[$meta['airline']] = true;
                }
                foreach ($meta['segments'] ?? [] as $segment) {
                    if (! empty($segment['airline'])) {
                        $used[$segment['airline']] = true;
                    }
                }
            }
            $routes = json_decode(
                file_get_contents(base_path('data/connection-demos.json')),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
            $companies = $connection->table('airline_catalog')
                ->select('code', 'name', 'iata_code')
                ->where('enabled', 1)
                ->orderByRaw('code')
                ->get()
                ->map(static fn (object $row): array => (array) $row)->all();
            $connection->beginTransaction();

            $count = 0;
            foreach ($companies as $index => $company) {
                if (isset($used[$company['code']])) {
                    continue;
                }
                $route = $routes[$index % count($routes)];
                $meta = $route['flight_details'];
                $meta['demo_key'] = 'wijha-airline-coverage-'.$company['code'];
                $meta['airline'] = $company['code'];
                $meta['flight_number'] = ($company['iata_code'] ?: $company['code']).'900';
                $meta['simulation'] = true;
                foreach ($meta['segments'] ?? [] as $n => $segment) {
                    $meta['segments'][$n]['airline'] = $company['code'];
                    $meta['segments'][$n]['flight_number'] = ($company['iata_code'] ?: $company['code']).(900
                        + $n);
                }
                $insert = $connection->table('offers')
                    ->insert([
                        'kind' => 'flight',
                        'title' => $route['city_from'].' إلى '.$route['city_to'].' — '
                                                    .$company['name']
                                                    .' (تجريبية)',
                        'city_from' => $route['city_from'],
                        'city_to' => $route['city_to'],
                        'description' => ('رحلة محاكاة لتجربة الموقع فقط. المسار والموعد والسعر ليست '
                            .'بيانات تشغيل ')
                                                    .'فعلية لشركة الطيران.',
                        'image_url' => $route['image_url'],
                        'price' => 1500 + $index % 400,
                        'aircraft_label' => 'Demo aircraft',
                        'seat_capacity' => 180,
                        'active' => 1,
                        'flight_details' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ]);
                $count++;
            }
            $connection->table('site_content')
                ->insert([
                    'content_key' => $marker,
                    'content_value' => (string) $count,
                ]);
            $connection->commit();
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        } finally {
            $connection->query()
                ->selectRaw('RELEASE_LOCK(?)', [$key])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
        }
    }
}
