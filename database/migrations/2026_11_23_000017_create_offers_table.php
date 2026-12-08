<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('offers');
    }

    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->increments('id');
            $table->enum('kind', ['flight', 'hotel']);
            $table->string('title', 160);
            $table->string('city_from', 100)->nullable();
            $table->string('city_to', 100);
            $table->text('description');
            $table->string('image_url', 500);
            $table->decimal('price', 10, 2);
            $table->string('aircraft_label', 100)->nullable();
            $table->unsignedSmallInteger('seat_capacity')->nullable();
            $table->boolean('active')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->longText('flight_details')->nullable();
            $table->string('provider_code', 64)->nullable();
            $table->string('provider_offer_id', 190)->nullable();
            $table->text('title_en')->nullable();
            $table->text('description_en')->nullable();
            $table->text('city_from_en')->nullable();
            $table->text('city_to_en')->nullable();
            $table->text('aircraft_label_en')->nullable();

            $table->index(['kind', 'city_to', 'active'], 'idx_search');
            $table->index(['provider_code', 'provider_offer_id'], 'offers_provider_reference_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
