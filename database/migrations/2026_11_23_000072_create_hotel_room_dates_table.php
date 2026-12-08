<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_room_dates');
    }

    public function up(): void
    {
        Schema::create('hotel_room_dates', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedInteger('room_id');
            $table->date('stay_date');
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedSmallInteger('inventory')->nullable();
            $table->tinyInteger('closed')->default(0);

            $table->primary(['room_id', 'stay_date']);

            $table->foreign('room_id', 'hotel_room_dates_ibfk_1')
                ->references('id')->on('hotel_rooms');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_room_dates');
    }
};
