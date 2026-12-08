<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class GlobalAirlinesService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AddDemoConnectionsService $addDemoConnectionsService,
        private readonly AdminToolsService $adminToolsService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminGlobalAirlines(): array
    {
        $panels = [];
        $query = trim((string) ($this->request->query('airline_q') ?? ''));
        $country = trim((string) ($this->request->query('airline_country') ?? ''));
        $state = (string) ($this->request->query('airline_enabled') ?? '');
        $where = ['1=1'];
        $args = [];
        if ($query !== '') {
            $where[] = '(code LIKE ? OR name LIKE ? OR iata_code LIKE ? OR icao_code LIKE ?)';
            for ($i = 0; $i < 4; $i++) {
                $args[] = '%'.$query.'%';
            }
        }
        if ($country !== '') {
            $where[] = 'country=?';
            $args[] = $country;
        }
        if (in_array($state, ['0', '1'], true)) {
            $where[] = 'enabled=?';
            $args[] = (int) $state;
        }
        $filter = implode(' AND ', $where);
        $airlines = $this->connection->table('airline_catalog')
            ->whereRaw($filter, $args);
        $total = $airlines->count();
        $pages = max(1, (int) ceil($total / 40));
        $page = max(1, min($pages, (int) ($this->request->query('airline_p') ?? 1)));
        $rows = $airlines->orderBy('name')
            ->forPage($page, 40)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $edit = null;
        if ((($this->request->query('airline_edit') ?? null) !== null)) {

            $q = $this->connection->table('airline_catalog')
                ->where('code', (string) $this->request->query('airline_edit'))
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $edit = $q->first(null, false) ?: null;
        }
        $responseData = [];
        $responseData['box'] = ['adminToolsService' => $this->adminToolsService];
        foreach ([
            'code' => 'رمز الشركة',
            'name' => 'اسم شركة الطيران',
            'name_en' => 'اسم شركة الطيران بالإنجليزي',
            'country_en' => 'الدولة بالإنجليزي',
            'country' => 'الدولة',
            'logo_url' => 'رابط الشعار HTTPS',
        ] as $field => $label) {
            $responseData['label-rows1'][] = [
                'label' => $label ?? null,
                'field' => $field ?? null,
                'edit' => $edit ?? null,
            ];
        }
        $responseData['checkline'] = [
            'edit' => $edit ?? null,
            'adminToolsService' => $this->adminToolsService,
            'total' => $total ?? null,
            'query' => $query ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.global-airlines.admin-global-airlines.panel',
            ['sections' => $responseData ?? []],
        );
        foreach ($this->connection->table('airline_catalog')
            ->selectRaw('DISTINCT country')
            ->where('country', '<>', '')
            ->orderByRaw('country')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $row) {
            $panels[] = $this->views->make(
                'admin.global-airlines.admin-global-airlines.option',
                ['country' => $country ?? null, 'row' => $row ?? null]
            );
        }
        $responseData = [];
        $responseData['btn'] = ['state' => $state ?? null];
        foreach ($rows->all() as $row) {
            $responseData['row-rows1'][] = [
                'row' => $row ?? null,
                'siteContextService' => $this->siteContextService,
                'adminToolsService' => $this->adminToolsService,
            ];
        }
        $responseData['pagination'] = true;
        for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
            $responseData['item-rows2'][] = [
                'siteContextService' => $this->siteContextService,
                'query' => $query ?? null,
                'country' => $country ?? null,
                'state' => $state ?? null,
                'i' => $i ?? null,
                'page' => $page ?? null,
            ];
        }
        $responseData['muted'] = true;
        $panels[] = $this->views->make(
            'admin.global-airlines.admin-global-airlines.panel-3',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    // Supplemental verified identities: reused IATA codes must not erase historical carriers.
    public function initializeCurrentAirlines(): void
    {
        $connection = $this->connection;
        $marker = 'current_airlines_20261008';

        $check = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', $marker)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($check->first(null, []))[0] ?? false) !== false) {
            return;
        }
        $rows = json_decode(
            file_get_contents(base_path('data/airlines-current.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $connection->beginTransaction();
        try {
            foreach ($rows as $row) {
                $code = $row['code'];

                $find = $connection->table('airline_catalog')
                    ->where('code', $code)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $existing = $find->first(null, false);
                if ($existing && $existing['name'] !== $row['name']) {
                    $legacy = $row['legacy'];
                    // Preserve custom administrator identities and any existing offers using this code.

                    $used = $connection->table('offers')
                        ->selectRaw('COUNT(*)')
                        ->where('kind', 'flight')
                        ->whereRaw('flight_details LIKE ?', ['%"'.$code.'"%'])
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    if (! $legacy || $existing['name'] !== $legacy['name']
                        || (int) (array_values($used->first(null, []))[0] ?? false) > 0) {
                        $code = 'CURRENT'.$code;
                        $existing = null;
                    } else {
                        $archive = 'OF'.$legacy['source_id'];
                        $connection->table('airline_catalog')
                            ->insertOrIgnoreUsing(['code', 'name', 'color', 'logo_url', 'country', 'iata_code',
                                'icao_code', 'callsign', 'source_active', 'enabled', 'source_id'], $connection
                                    ->table('airline_catalog')
                                    ->selectRaw(('?,name,color,NULL,country,iata_code,icao_code,callsign,'
                                                                            .'source_active,0,source_id'),
                                        [$archive])
                                    ->where('code', $code));
                        $connection->table('airline_catalog')
                            ->where('code', $code)
                            ->update([
                                'name' => $row['name'],
                                'country' => $row['country'],
                                'iata_code' => $row['code'],
                                'icao_code' => null,
                                'callsign' => '',
                                'source_active' => null,
                                'enabled' => 1,
                                'source_id' => null,
                            ]);

                        continue;
                    }
                }
                $connection->table('airline_catalog')
                    ->insertOrIgnore([
                        'code' => $code,
                        'name' => $row['name'],
                        'color' => '#176581',
                        'logo_url' => 'https://www.gstatic.com/flights/airline_logos/70px/'.$row['code']
                                                    .'.png',
                        'country' => $row['country'],
                        'iata_code' => $row['code'],
                        'enabled' => 1,
                    ]);
            }
            $connection->table('site_content')
                ->insert([
                    'content_key' => $marker,
                    'content_value' => ('Verified supplemental carrier identities; source links in '
                        .'data/airlines-current.json'),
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
        }
    }

    public function initializeExpandedFlights(): void
    {
        $connection = $this->connection;

        $check = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'expanded_demo_flights_v1')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($check->first(null, []))[0] ?? false) === false) {
            $this->addDemoConnectionsService->addDemoConnections();
            $connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'expanded_demo_flights_v1',
                    'content_value' => '1',
                ]);
        }
    }

    public function initializeGlobalAirlines(): void
    {
        $connection = $this->connection;

        $check = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'global_airlines_v1')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($check->first(null, []))[0] ?? false) !== false) {
            return;
        }
        $columns = $connection->getSchemaBuilder()->getColumns('airline_catalog');
        $existing = array_column($columns, 'name');
        $changes = [];
        foreach ($columns as $column) {
            if ($column['name'] === 'code' && $column['type'] === 'varchar(3)') {
                $changes[] = 'MODIFY code VARCHAR(16) NOT NULL';
            }
        }
        foreach ([
            'country' => 'VARCHAR(120) NOT NULL DEFAULT \'\'',
            'iata_code' => 'VARCHAR(3) DEFAULT NULL',
            'icao_code' => 'VARCHAR(4) DEFAULT NULL',
            'callsign' => 'VARCHAR(120) NOT NULL DEFAULT \'\'',
            'source_active' => 'TINYINT(1) DEFAULT NULL',
            'enabled' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'source_id' => 'INT DEFAULT NULL',
        ] as $field => $definition) {
            if (! in_array($field, $existing, true)) {
                $changes[] = 'ADD COLUMN '.$field.' '.$definition;
            }
        }
        if ($changes) {
            $connection->unprepared('ALTER TABLE airline_catalog '.implode(', ', $changes));
        }
        $rows = json_decode(
            file_get_contents(base_path('data/airlines.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $connection->beginTransaction();
        try {

            foreach ($rows as $row) {
                $logo = $row['iata'] ? 'https://www.gstatic.com/flights/airline_logos/70px/'.$row['iata']
                    .'.png' : null;
                $insert = $connection->table('airline_catalog')
                    ->insertOrIgnore([
                        'code' => $row['code'],
                        'name' => $row['name'],
                        'color' => '#176581',
                        'logo_url' => $logo,
                        'country' => $row['country'],
                        'iata_code' => $row['iata'],
                        'icao_code' => $row['icao'],
                        'callsign' => $row['callsign'],
                        'source_active' => (int) $row['source_active'],
                        'enabled' => (int) $row['source_active'],
                        'source_id' => $row['source_id'],
                    ]);
                $meta = $connection->table('airline_catalog')
                    ->where('code', $row['code'])
                    ->whereRaw('source_id IS NULL')
                    ->update([
                        'country' => $row['country'],
                        'iata_code' => $row['iata'],
                        'icao_code' => $row['icao'],
                        'callsign' => $row['callsign'],
                        'source_active' => (int) $row['source_active'],
                        'source_id' => $row['source_id'],
                    ]);
            }
            $connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'global_airlines_v1',
                    'content_value' => 'OpenFlights snapshot imported 2026-10-07',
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
        }
    }
}
