<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Log;

#[Scoped]
final class CatalogTranslations
{
    private ?array $dictionary = null;
    private array $offers = [];

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly Factory $http,
        private readonly SiteContextService $context,
    ) {}

    public function english(?string $source, bool $useProvider = false): ?string
    {
        $source = trim((string) $source);
        if ($source === '') {
            return null;
        }
        if (! preg_match('/\p{Arabic}/u', $source)) {
            return $source;
        }
        $this->dictionary ??= json_decode(
            file_get_contents(resource_path('translations/catalog.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        if (isset($this->dictionary[$source])) {
            return $this->dictionary[$source];
        }
        if (! $useProvider || ! ($url = config('catalog.translator_url'))) {
            return null;
        }
        try {
            $translated = $this->http->asJson()->timeout(8)->post($url, array_filter([
                'q' => $source,
                'source' => 'ar',
                'target' => 'en',
                'format' => 'text',
                'api_key' => config('catalog.translator_key'),
            ]))->throw()->json('translatedText');
            if (is_string($translated) && trim($translated) !== '' && ! preg_match('/\p{Arabic}/u', $translated)) {
                return $this->dictionary[$source] = trim($translated);
            }
        } catch (\Illuminate\Http\Client\HttpClientException $error) {
            Log::warning('Catalog translation provider unavailable.', ['exception' => $error::class]);
        }

        return null;
    }

    public function forWrite(
        string $source,
        ?string $entered,
        ?string $previousSource = null,
        ?string $previousEnglish = null,
    ): ?string {
        $entered = trim((string) $entered);
        if ($entered !== '' && ($previousSource === $source || $entered !== $previousEnglish)) {
            return $entered;
        }
        if ($previousSource === $source && $previousEnglish) {
            return $previousEnglish;
        }

        return $this->english($source, true);
    }

    public function display(string $source, ?string $english): string
    {
        if ($this->context->currentLanguage() !== 'en') {
            return $source;
        }

        return $english ?: ($this->english($source) ?? $source);
    }

    public function offer(array $row, string $field, bool $isOffer = true): string
    {
        $source = (string) ($row[$field] ?? '');
        if ($this->context->currentLanguage() !== 'en' || $source === '') {
            return $source;
        }
        if (! empty($row[$field.'_en'])) {
            return $row[$field.'_en'];
        }
        $id = $row['offer_id'] ?? ($isOffer ? ($row['id'] ?? null) : null);
        if ($id) {
            $this->offers[$id] ??= (array) $this->connection->table('offers')->find($id);
            $offer = $this->offers[$id];
            if (($offer[$field] ?? null) === $source && ! empty($offer[$field.'_en'])) {
                return $offer[$field.'_en'];
            }
        }

        return $this->english($source) ?? $source;
    }

    public function label(array $row): string
    {
        $source = (string) ($row['name_ar'] ?? '');
        if ($this->context->currentLanguage() !== 'en') {
            return $source;
        }

        return ($row['name_en'] ?? null) ?: ($this->english($source) ?? $source);
    }

    public function fill(bool $useProvider = false): int
    {
        $missing = 0;
        foreach (config('catalog.tables') as $table => ['key' => $key, 'fields' => $fields]) {
            $this->connection->table($table)->chunkById(250, function ($rows) use (
                $table, $key, $fields, $useProvider, &$missing
            ) {
                foreach ($rows as $row) {
                    $details = json_decode($row->details ?? '', true) ?: [];
                    foreach ($fields as $field => $column) {
                        if (trim((string) $row->$column) !== '' || trim((string) $row->$field) === '') {
                            continue;
                        }
                        $english = trim((string) ($details[$column] ?? '')) ?: $this->english($row->$field, $useProvider);
                        if ($english === null) {
                            $missing++;
                            continue;
                        }
                        $this->connection->table($table)->where($key, $row->$key)
                            ->where($field, $row->$field)
                            ->where(fn ($q) => $q->whereNull($column)->orWhere($column, ''))
                            ->update([$column => $english]);
                    }
                }
            }, $key);
        }

        return $missing
            + $this->fillDetails('offers', 'id', $useProvider)
            + $this->fillDetails('hotel_rooms', 'id', $useProvider);
    }

    private function fillDetails(string $table, string $key, bool $useProvider): int
    {
        $missing = 0;
        $column = $table === 'offers' ? 'flight_details' : 'details';
        $query = $this->connection->table($table)->whereNotNull($column);
        $query->chunkById(200, function ($rows) use ($table, $key, $column, $useProvider, &$missing) {
            foreach ($rows as $row) {
                $data = json_decode($row->$column, true);
                if (! is_array($data)) {
                    continue;
                }
                $before = $data;
                if ($table === 'offers') {
                    foreach (array_keys($data['fares'] ?? []) as $fare) {
                        if (is_array($data['fares'][$fare])) {
                            $missing += $this->fillText(
                                $data['fares'][$fare], ['name', 'cancel', 'change', 'seat', 'meal_policy'], $useProvider,
                            );
                        }
                    }
                } else {
                    $missing += $this->fillText($data, ['beds', 'description', 'amenities'], $useProvider);
                }
                if ($before !== $data) {
                    $this->connection->table($table)->where($key, $row->$key)
                        ->where($column, $row->$column)->update([
                            $column => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        ]);
                }
            }
        }, $key);

        return $missing;
    }

    private function fillText(array &$data, array $fields, bool $useProvider): int
    {
        $missing = 0;
        foreach ($fields as $field) {
            $source = $data[$field] ?? null;
            if (! is_string($source) || trim($source) === '' || ! empty($data[$field.'_en'])) {
                continue;
            }
            $translated = $this->english($source, $useProvider);
            if ($translated === null) {
                $missing++;
            } else {
                $data[$field.'_en'] = $translated;
            }
        }

        return $missing;
    }
}
