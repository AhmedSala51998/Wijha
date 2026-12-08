<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('booking_seats');
    }

    public function up(): void
    {
        Schema::create('booking_seats', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedInteger('offer_id');
            $table->date('travel_date');
            $table->integer('segment_index');
            $table->integer('passenger_index');
            $table->string('seat_code', 8);
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['offer_id', 'travel_date', 'segment_index', 'seat_code'], 'unique_seat');
            $table->unique(['booking_id', 'offer_id', 'travel_date', 'segment_index', 'passenger_index'], 'unique_passenger');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
