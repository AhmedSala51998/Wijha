<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('price_alerts')
            && (! Schema::hasColumn('price_alerts', 'stay_data')
                || ! Schema::hasColumn('price_alerts', 'stay_hash')
                || ! Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target_stay', 'unique'));
    }

    public function up(): void
    {
        if (! Schema::hasTable('price_alerts')) {
            return;
        }

        if (! Schema::hasColumn('price_alerts', 'stay_data')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->text('stay_data')->nullable();
            });
        }
        if (! Schema::hasColumn('price_alerts', 'stay_hash')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->char('stay_hash', 40)->default('');
            });
        }

        if (Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target', 'unique')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->dropUnique('uq_price_alert_user_offer_date_target');
            });
        }

        DB::statement('DELETE pa_dup FROM price_alerts AS pa_dup '
            .'INNER JOIN price_alerts AS pa_keep ON pa_dup.user_id = pa_keep.user_id '
            .'AND pa_dup.offer_id = pa_keep.offer_id '
            .'AND pa_dup.travel_date = pa_keep.travel_date '
            .'AND pa_dup.target_price = pa_keep.target_price '
            .'AND pa_dup.stay_hash = pa_keep.stay_hash '
            .'AND pa_dup.id > pa_keep.id');

        if (! Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target_stay', 'unique')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->unique(
                    ['user_id', 'offer_id', 'travel_date', 'target_price', 'stay_hash'],
                    'uq_price_alert_user_offer_date_target_stay'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('price_alerts')) {
            return;
        }

        if (Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target_stay', 'unique')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->dropUnique('uq_price_alert_user_offer_date_target_stay');
            });
        }
        if (Schema::hasColumn('price_alerts', 'stay_data')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->dropColumn('stay_data');
            });
        }
        if (Schema::hasColumn('price_alerts', 'stay_hash')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->dropColumn('stay_hash');
            });
        }
        DB::statement('DELETE pa_dup FROM price_alerts AS pa_dup '
            .'INNER JOIN price_alerts AS pa_keep ON pa_dup.user_id = pa_keep.user_id '
            .'AND pa_dup.offer_id = pa_keep.offer_id '
            .'AND pa_dup.travel_date = pa_keep.travel_date '
            .'AND pa_dup.target_price = pa_keep.target_price '
            .'AND pa_dup.id > pa_keep.id');
        if (! Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target', 'unique')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->unique(
                    ['user_id', 'offer_id', 'travel_date', 'target_price'],
                    'uq_price_alert_user_offer_date_target'
                );
            });
        }
    }
};
