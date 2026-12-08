<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_asset_depreciations')
            && Schema::hasTable('accounting_fixed_assets')
            && Schema::hasTable('accounting_entries');
    }

    public function up(): void
    {
        DB::statement("UPDATE accounting_asset_depreciations AS d
            JOIN accounting_fixed_assets AS a ON a.id = d.asset_id
            JOIN accounting_entries AS e ON e.id = d.entry_id
            SET e.entry_date = LAST_DAY(e.entry_date)
            WHERE e.source_type = 'asset_depreciation'
              AND e.entry_date < COALESCE(a.depreciation_start_date, a.in_service_date, a.acquisition_date)
              AND DATE_FORMAT(e.entry_date, '%Y-%m') = DATE_FORMAT(
                  COALESCE(a.depreciation_start_date, a.in_service_date, a.acquisition_date), '%Y-%m'
              )");
    }

    public function down(): void
    {
        // Keep corrected posted entry dates when rolling back this migration.
    }
};
