<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('payments');
    }

    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->string('provider', 32)->default('demo');
            $table->string('method', 16)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->string('provider_reference', 100)->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'paid_demo'])->default('pending');
            $table->dateTime('paid_at')->nullable();
            $table->string('provider_status', 190)->nullable();
            $table->string('idempotency_key', 190)->nullable();

            $table->unique('booking_id', 'booking_id');

            $table->foreign('booking_id', 'payments_ibfk_1')
                ->references('id')->on('bookings')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
