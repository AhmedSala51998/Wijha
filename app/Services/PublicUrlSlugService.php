<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class PublicUrlSlugService
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /** @return array<string, array{slug: string, resource: string}> */
    public function mappings(string $path): array
    {
        $path = '/'.trim((string) parse_url($path, PHP_URL_PATH), '/');
        $path = preg_replace('#^/(?:ar|en)(?=/)#', '', $path) ?: $path;

        return match ($path) {
            '/admin/accounting' => [
                'booking_id' => ['slug' => 'booking_slug', 'resource' => 'bookings'],
                'invoice_id' => ['slug' => 'accounting_invoice_slug', 'resource' => 'accounting_invoices'],
                'adjustment_id' => ['slug' => 'adjustment_slug', 'resource' => 'accounting_invoice_adjustments'],
                'account_id' => ['slug' => 'account_slug', 'resource' => 'accounting_accounts'],
                'reconciliation_id' => ['slug' => 'reconciliation_slug', 'resource' => 'accounting_bank_reconciliations'],
            ],
            '/admin/bookings' => [
                'detail' => ['slug' => 'booking_slug', 'resource' => 'bookings'],
                'customer' => ['slug' => 'customer_slug', 'resource' => 'users'],
            ],
            '/admin/other' => [
                'detail' => ['slug' => 'booking_slug', 'resource' => 'bookings'],
                'customer' => ['slug' => 'customer_slug', 'resource' => 'users'],
                'edit' => ['slug' => 'staff_slug', 'resource' => 'users'],
            ],
            '/admin/offers' => [
                'edit' => ['slug' => 'offer_slug', 'resource' => 'offers'],
                'reverse' => ['slug' => 'return_offer_slug', 'resource' => 'offers'],
            ],
            '/admin/hotels' => [
                'hotel' => ['slug' => 'hotel_slug', 'resource' => 'offers'],
                'room' => ['slug' => 'room_slug', 'resource' => 'hotel_rooms'],
            ],
            '/admin/roles' => [
                'role' => ['slug' => 'role_slug', 'resource' => 'roles'],
            ],
            '/admin/staff' => [
                'edit' => ['slug' => 'staff_slug', 'resource' => 'users'],
            ],
            '/search', '/offer', '/checkout', '/mixed-hotel' => [
                'id' => ['slug' => 'offer_slug', 'resource' => 'offers'],
                'room_id' => ['slug' => 'room_slug', 'resource' => 'hotel_rooms'],
            ],
            '/payment', '/confirmation', '/travel-document', '/seats', '/hotel-review',
            '/booking-change', '/cancel-booking' => [
                'id' => ['slug' => 'booking_slug', 'resource' => 'bookings'],
            ],
            '/support' => [
                'booking' => ['slug' => 'booking_slug', 'resource' => 'bookings'],
                'ticket' => ['slug' => 'ticket_slug', 'resource' => 'support_tickets'],
            ],
            '/travelers' => [
                'edit' => ['slug' => 'traveler_slug', 'resource' => 'saved_travelers'],
            ],
            '/alerts' => [
                'offer_id' => ['slug' => 'offer_slug', 'resource' => 'offers'],
            ],
            default => [],
        };
    }

    public function slugFor(string $resource, int $id): ?string
    {
        if ($id < 1) {
            return null;
        }
        $schema = $this->connection->getSchemaBuilder();
        if (! $schema->hasTable($resource)
            || ! $this->connection->table($resource)->where('id', $id)->exists()) {
            return null;
        }
        $slug = $this->connection->table('public_url_slugs')
            ->where('resource', $resource)->where('record_id', $id)->value('slug');
        if (is_string($slug) && preg_match('/^[a-f0-9]{40}$/D', $slug)) {
            return $slug;
        }

        $candidate = bin2hex(random_bytes(20));
        $this->connection->table('public_url_slugs')->insertOrIgnore([
            'resource' => $resource,
            'record_id' => $id,
            'slug' => $candidate,
        ]);

        $slug = $this->connection->table('public_url_slugs')
            ->where('resource', $resource)->where('record_id', $id)->value('slug');

        return is_string($slug) && preg_match('/^[a-f0-9]{40}$/D', $slug) ? $slug : null;
    }

    public function resolve(string $resource, string $slug): ?int
    {
        if (! preg_match('/^[a-f0-9]{40}$/D', $slug)) {
            return null;
        }

        $id = $this->connection->table('public_url_slugs')
            ->where('resource', $resource)->where('slug', $slug)->value('record_id');

        return $id ? (int) $id : null;
    }

    public function urlQuery(string $path, array $query): array
    {
        foreach ($this->mappings($path) as $source => $mapping) {
            if (! array_key_exists($source, $query)) {
                continue;
            }
            $value = $query[$source];
            if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1) {
                continue;
            }
            $slug = $this->slugFor($mapping['resource'], (int) $value);
            unset($query[$source]);
            if ($slug !== null) {
                $query[$mapping['slug']] = $slug;
            }
        }

        return $query;
    }
}
