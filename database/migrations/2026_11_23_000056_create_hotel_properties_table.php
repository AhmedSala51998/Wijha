<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_properties');
    }

    public function up(): void
    {
        Schema::create('hotel_properties', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedInteger('offer_id');
            $table->string('city_id', 20)->nullable();
            $table->string('country', 100)->default('');
            $table->string('address', 250)->default('');
            $table->unsignedTinyInteger('stars')->default(0);
            $table->text('amenities')->nullable();
            $table->text('photos')->nullable();
            $table->char('check_in_time', 5)->default('15:00');
            $table->char('check_out_time', 5)->default('12:00');
            $table->text('policies')->nullable();
            $table->string('official_url', 500)->nullable();
            $table->tinyInteger('sample_listing')->default(1);
            $table->text('details')->nullable();
            $table->string('provider_property_id', 190)->nullable();
            $table->text('country_en')->nullable();
            $table->text('address_en')->nullable();
            $table->text('amenities_en')->nullable();
            $table->text('policies_en')->nullable();

            $table->primary('offer_id');
            $table->index('provider_property_id', 'hotel_properties_provider_property_index');

            $table->foreign('offer_id', 'hotel_properties_ibfk_1')
                ->references('id')->on('offers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_properties');
    }
};
