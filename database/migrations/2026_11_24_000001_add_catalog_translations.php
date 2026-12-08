<?php

use App\Services\CatalogTranslations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (config('catalog.tables') as $name => $table) {
            $missing = array_diff($table['fields'], Schema::getColumnListing($name));
            if ($missing) {
                Schema::table($name, function (Blueprint $blueprint) use ($missing) {
                    foreach ($missing as $column) {
                        $blueprint->text($column)->nullable();
                    }
                });
            }
        }
        foreach (DB::table('hotel_properties')->whereNotNull('details')->cursor() as $property) {
            $details = json_decode($property->details, true);
            if (! empty($details['title_en'])) {
                DB::table('offers')->where('id', $property->offer_id)
                    ->whereNull('title_en')->update(['title_en' => $details['title_en']]);
            }
        }
        app(CatalogTranslations::class)->fill();
    }

    public function down(): void
    {
        // Existing translations may predate this migration. Preserve them on rollback.
    }
};
