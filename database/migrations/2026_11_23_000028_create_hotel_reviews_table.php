<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('hotel_reviews');
    }

    public function up(): void
    {
        Schema::create('hotel_reviews', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('offer_id');
            $table->tinyInteger('rating');
            $table->text('review_text');
            $table->string('status', 20)->default('pending');
            $table->dateTime('created_at')->useCurrent();

            $table->unique('booking_id', 'booking_id');
            $table->index(['offer_id', 'status'], 'offer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_reviews');
    }
};
