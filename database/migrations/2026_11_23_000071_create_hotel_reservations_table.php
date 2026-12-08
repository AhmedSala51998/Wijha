<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_reservations');
    }

    public function up(): void
    {
        Schema::create('hotel_reservations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedBigInteger('booking_id');
            $table->unsignedInteger('room_id');
            $table->unsignedTinyInteger('rooms');
            $table->unsignedTinyInteger('adults');
            $table->unsignedTinyInteger('children');
            $table->text('child_ages')->nullable();
            $table->enum('stay_type', ['individual', 'family'])->default('individual');

            $table->primary('booking_id');
            $table->index('room_id', 'room_id');

            $table->foreign('booking_id', 'hotel_reservations_ibfk_1')
                ->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('room_id', 'hotel_reservations_ibfk_2')
                ->references('id')->on('hotel_rooms');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_reservations');
    }
};
