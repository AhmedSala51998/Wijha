<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class PaymentMethodCatalogService
{
    private const CONTENT_KEY = 'payment_methods_v1';

    public function __construct(private readonly ConnectionInterface $connection) {}

    public function all(): array
    {
        $row = $this->connection->table('site_content')
            ->where('content_key', self::CONTENT_KEY)
            ->value('content_value');
        if (is_string($row)) {
            $decoded = json_decode($row, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded, static fn ($method): bool => is_array($method)
                    && isset($method['code'], $method['name_ar'], $method['name_en'])));
            }
        }

        return $this->defaults();
    }

    public function enabled(): array
    {
        return array_values(array_filter($this->all(), static fn (array $method): bool => ! empty($method['enabled'])));
    }

    public function findEnabled(string $code): ?array
    {
        foreach ($this->enabled() as $method) {
            if (($method['code'] ?? null) === $code) {
                return $method;
            }
        }

        return null;
    }

    public function label(?string $code, string $language = 'ar'): string
    {
        foreach ($this->all() as $method) {
            if (($method['code'] ?? null) === $code) {
                return (string) ($language === 'en' ? $method['name_en'] : $method['name_ar']);
            }
        }

        return (string) ($code ?: '—');
    }

    public function save(array $methods): void
    {
        $this->connection->table('site_content')->updateOrInsert(
            ['content_key' => self::CONTENT_KEY],
            ['content_value' => json_encode(array_values($methods), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
        );
    }

    private function defaults(): array
    {
        return [
            [
                'code' => 'visa',
                'name_ar' => 'بطاقة Visa',
                'name_en' => 'Visa card',
                'hint_ar' => 'تجربة واجهة البطاقة',
                'hint_en' => 'Demo card interface',
                'enabled' => true,
                'icon' => 'visa',
            ],
            [
                'code' => 'tabby',
                'name_ar' => 'تابي',
                'name_en' => 'Tabby',
                'hint_ar' => 'دفع تجريبي، دون تقسيط حقيقي',
                'hint_en' => 'Demo payment; no real installments',
                'enabled' => true,
                'icon' => 'tabby',
            ],
            [
                'code' => 'tamara',
                'name_ar' => 'تمارا',
                'name_en' => 'Tamara',
                'hint_ar' => 'دفع تجريبي، دون تقسيط حقيقي',
                'hint_en' => 'Demo payment; no real installments',
                'enabled' => true,
                'icon' => 'tamara',
            ],
        ];
    }
}
