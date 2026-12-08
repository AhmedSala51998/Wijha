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
            && ! Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target', 'unique');
    }

    public function up(): void
    {
        if (! Schema::hasTable('price_alerts')) {
            return;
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

    public function down(): void
    {
        if (Schema::hasTable('price_alerts')
            && Schema::hasIndex('price_alerts', 'uq_price_alert_user_offer_date_target', 'unique')) {
            Schema::table('price_alerts', function (Blueprint $table): void {
                $table->dropUnique('uq_price_alert_user_offer_date_target');
            });
        }
    }
};
