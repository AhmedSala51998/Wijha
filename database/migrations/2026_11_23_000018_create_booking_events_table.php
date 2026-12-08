<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('booking_events');
    }

    public function up(): void
    {
        Schema::create('booking_events', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->string('event_key', 80);
            $table->text('details');
            $table->dateTime('created_at')->useCurrent();

            $table->index('booking_id', 'booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
    }
};
