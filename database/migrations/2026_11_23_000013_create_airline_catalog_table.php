<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('airline_catalog');
    }

    public function up(): void
    {
        Schema::create('airline_catalog', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->string('code', 16);
            $table->string('name', 120);
            $table->char('color', 7);
            $table->string('logo_url', 500)->nullable();
            $table->string('country', 120)->default('');
            $table->string('iata_code', 3)->nullable();
            $table->string('icao_code', 4)->nullable();
            $table->string('callsign', 120)->default('');
            $table->boolean('source_active')->nullable();
            $table->boolean('enabled')->default(1);
            $table->integer('source_id')->nullable();
            $table->text('name_en')->nullable();
            $table->text('country_en')->nullable();

            $table->primary('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airline_catalog');
    }
};
