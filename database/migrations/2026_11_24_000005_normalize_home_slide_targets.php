<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_PAGES = [
        'home', 'search', 'offer', 'guide', 'checkout', 'booking_change', 'payment', 'pay',
        'confirmation', 'travel_document', 'my', 'account', 'favorite_state', 'traveler_data',
        'profile_settings', 'travelers', 'favorites', 'alerts', 'notifications', 'loyalty',
        'login', 'register', 'signup', 'authenticate', 'logout', 'support', 'mixed_hotel',
        'hotel_review', 'forgot', 'send_reset', 'resend_reset', 'reset_code', 'verify_reset',
        'new_password', 'save_reset', 'flight_results', 'flight_panels', 'flight_select',
        'cancel_booking', 'create', 'discount', 'seats', 'services', 'missing',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('site_content')) {
            return;
        }

        foreach (['home_slides_ar', 'home_slides_en'] as $key) {
            $raw = DB::table('site_content')->where('content_key', $key)->value('content_value');
            if (! is_string($raw) || $raw === '') {
                continue;
            }

            $slides = json_decode($raw, true);
            if (! is_array($slides)) {
                continue;
            }

            $changed = false;
            foreach ($slides as &$slide) {
                if (! is_array($slide) || ! isset($slide[5]) || ! is_string($slide[5])) {
                    continue;
                }

                $target = $slide[5];
                if (! str_starts_with($target, '/?') && ! str_starts_with($target, '/index.php?')) {
                    continue;
                }

                parse_str((string) parse_url($target, PHP_URL_QUERY), $query);
                $page = $query['page'] ?? null;
                if (! is_string($page) || ! in_array($page, self::LEGACY_PAGES, true)) {
                    continue;
                }

                unset($query['page']);
                $path = $page === 'home' ? '/' : '/'.str_replace('_', '-', $page);
                $slide[5] = $path.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));
                $changed = true;
            }
            unset($slide);

            if ($changed) {
                DB::table('site_content')->where('content_key', $key)->update([
                    'content_value' => json_encode($slides, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Existing content is intentionally retained in its canonical Laravel URL form.
    }
};
