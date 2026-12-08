<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('bookings');
    }

    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->string('reference_code', 32);
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('offer_id');
            $table->string('contact_name', 150);
            $table->string('contact_email', 190);
            $table->string('contact_phone', 32);
            $table->date('travel_date');
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('guests');
            $table->decimal('total', 10, 2);
            $table->enum('status', ['pending_payment', 'paid_demo', 'cancelled'])->default('pending_payment');
            $table->timestamp('created_at')->useCurrent();
            $table->longText('flight_details')->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->string('cancel_reason', 80)->nullable();
            $table->decimal('original_total', 12, 2)->nullable();
            $table->string('provider_code', 64)->nullable();
            $table->string('provider_booking_id', 190)->nullable();
            $table->string('provider_booking_status', 50)->nullable();
            $table->string('provider_idempotency_key', 100)->nullable();
            $table->string('supplier_code', 190)->nullable();
            $table->string('supplier_booking_reference', 190)->nullable();

            $table->unique('reference_code', 'reference_code');
            $table->unique(['provider_code', 'provider_booking_id'], 'bookings_provider_booking_unique');
            $table->index('offer_id', 'offer_id');
            $table->index('user_id', 'user_id');
            $table->index('contact_email', 'idx_contact');
            $table->index('status', 'idx_status');

            $table->foreign('offer_id', 'bookings_ibfk_1')
                ->references('id')->on('offers');
            $table->foreign('user_id', 'bookings_ibfk_2')
                ->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
