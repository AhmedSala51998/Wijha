<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_reservation_rooms');
    }

    public function up(): void
    {
        Schema::create('hotel_reservation_rooms', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedBigInteger('booking_id');
            $table->unsignedInteger('room_id');
            $table->unsignedTinyInteger('rooms');

            $table->primary(['booking_id', 'room_id']);
            $table->index('room_id', 'room_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_reservation_rooms');
    }
};
