<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('payment_provider_events');
    }

    public function up(): void
    {
        Schema::create('payment_provider_events', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('provider', 40);
            $table->string('event_id', 190);
            $table->string('event_type', 80)->nullable();
            $table->string('provider_reference', 190)->nullable();
            $table->char('payload_hash', 64);
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_error', 500)->nullable();

            $table->unique(['provider', 'event_id'], 'payment_provider_events_unique_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_provider_events');
    }
};
