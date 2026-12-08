<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('passengers');
    }

    public function up(): void
    {
        Schema::create('passengers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->string('full_name', 150);
            $table->string('nationality', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('passport_encrypted')->nullable();
            $table->date('passport_expiry')->nullable();

            $table->index('booking_id', 'booking_id');

            $table->foreign('booking_id', 'passengers_ibfk_1')
                ->references('id')->on('bookings')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passengers');
    }
};
