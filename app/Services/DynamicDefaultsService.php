<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;

#[Scoped]
final class DynamicDefaultsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly FlightAirportService $flightAirportService,
        private readonly HomeFaqService $homeFaqService,
        private readonly HomeSlidesService $homeSlidesService,
        private readonly SiteSettingsService $siteSettingsService,
    ) {}

    // Initial content only. Public rendering reads the stored rows after initialization.
    public function initialAirlines(): array
    {
        return [
            'F3' => ['name' => 'طيران أديل', 'color' => '#542a79'],
            'XY' => ['name' => 'طيران ناس', 'color' => '#00aaa6'],
            'MS' => ['name' => 'مصر للطيران', 'color' => '#002d63'],
            'SV' => ['name' => 'السعودية', 'color' => '#007e54'],
            'SM' => ['name' => 'إير كايرو', 'color' => '#48207b'],
            'NP' => ['name' => 'النيل للطيران', 'color' => '#112440'],
        ];
    }

    public function initializeDynamicContent(): void
    {
        if (! $this->siteSettingsService->adminSchemaReady()) {
            return;
        }
        $connection = $this->connection;

        $check = $connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'dynamic_content_initialized_v1')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($check->first(null, []))[0] ?? false) !== false) {
            return;
        }
        $connection->beginTransaction();
        try {

            foreach ($this->initialAirlines() as $code => $row) {
                $insert = $connection->table('airline_catalog')
                    ->insertOrIgnore([
                        'code' => $code,
                        'name' => $row['name'],
                        'color' => $row['color'],
                        'logo_url' => 'https://www.gstatic.com/flights/airline_logos/70px/'.$code.'.png',
                    ]);
            }

            foreach (['ar', 'en'] as $lang) {
                $slides = $this->homeSlidesService->defaultHomeSlides($lang === 'en');
                // Preserve any saved legacy homepage text when seeding its carousel.
                foreach (['eyebrow', 'title', 'accent', 'description'] as $i => $field) {
                    $check = $connection->table('site_content')
                        ->select('content_value')
                        ->where('content_key', 'home_'.$field.'_'.$lang)
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $value = (array_values($check->first(null, []))[0] ?? false);
                    if (is_string($value) && $value !== '') {
                        $slides[0][$i] = $value;
                    }
                }
                $settings = $connection->table('site_content')
                    ->insertOrIgnore([
                        'content_key' => 'home_slides_'.$lang,
                        'content_value' => json_encode($slides, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ]);
            }
            $settings = $connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'home_faq',
                    'content_value' => json_encode(
                        $this->homeFaqService->defaultHomeFaq(),
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    ),
                ]);
            // Store reference airport defaults in each existing offer, preserving edited metadata.

            foreach ($connection->table('offers')
                ->select('id', 'city_from', 'city_to', 'flight_details')
                ->where('kind', 'flight')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row)->all() as $offer) {
                $meta = json_decode((string) $offer['flight_details'], true);
                if (! is_array($meta)) {
                    continue;
                }
                $changed = false;
                foreach (['from' => 'city_from', 'to' => 'city_to'] as $side => $field) {
                    if (! isset($meta[$side.'_airport'])) {
                        $meta[$side.'_airport'] = $this->flightAirportService->flightAirport((string) $offer[$field]);
                        $changed = true;
                    }
                }
                if (! isset($meta['flight_number']) && isset($meta['airline'])) {
                    $meta['flight_number'] = $meta['airline'].(200 + (int) $offer['id']);
                    $changed = true;
                }
                if ($changed) {
                    $update = $connection->table('offers')
                        ->where('id', $offer['id'])
                        ->update([
                            'flight_details' => json_encode($meta, JSON_UNESCAPED_UNICODE |
                                JSON_THROW_ON_ERROR),
                        ]);
                }
            }
            $settings = $connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'dynamic_content_initialized_v1',
                    'content_value' => '1',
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
