<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('booking_flight_legs');
    }

    public function up(): void
    {
        Schema::create('booking_flight_legs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedInteger('offer_id');
            $table->date('travel_date');
            $table->string('fare_key', 20);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedTinyInteger('seat_count');

            $table->index('booking_id', 'booking_id');
            $table->index(['offer_id', 'travel_date'], 'idx_flight_date');

            $table->foreign('booking_id', 'booking_flight_legs_ibfk_1')
                ->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('offer_id', 'booking_flight_legs_ibfk_2')
                ->references('id')->on('offers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_flight_legs');
    }
};
