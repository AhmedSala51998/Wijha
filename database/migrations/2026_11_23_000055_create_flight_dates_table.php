<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('flight_dates');
    }

    public function up(): void
    {
        Schema::create('flight_dates', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedInteger('offer_id');
            $table->date('travel_date');
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->tinyInteger('closed')->default(0);

            $table->primary(['offer_id', 'travel_date']);

            $table->foreign('offer_id', 'flight_dates_ibfk_1')
                ->references('id')->on('offers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_dates');
    }
};
