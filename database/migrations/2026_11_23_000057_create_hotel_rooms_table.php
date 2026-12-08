<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_rooms');
    }

    public function up(): void
    {
        Schema::create('hotel_rooms', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->increments('id');
            $table->unsignedInteger('offer_id');
            $table->string('name', 120);
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('inventory')->default(10);
            $table->unsignedTinyInteger('max_adults')->default(2);
            $table->unsignedTinyInteger('max_children')->default(2);
            $table->tinyInteger('breakfast')->default(0);
            $table->tinyInteger('refundable')->default(0);
            $table->tinyInteger('active')->default(1);
            $table->text('details')->nullable();
            $table->string('provider_room_id', 190)->nullable();
            $table->text('name_en')->nullable();

            $table->index('offer_id', 'offer_id');
            $table->index('provider_room_id', 'hotel_rooms_provider_room_index');

            $table->foreign('offer_id', 'hotel_rooms_ibfk_1')
                ->references('id')->on('offers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_rooms');
    }
};
