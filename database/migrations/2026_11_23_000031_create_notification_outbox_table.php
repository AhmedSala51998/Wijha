<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('notification_outbox');
    }

    public function up(): void
    {
        Schema::create('notification_outbox', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('event_key', 120);
            $table->string('email', 190);
            $table->string('subject', 190);
            $table->text('body');
            $table->string('status', 20)->default('queued');
            $table->integer('attempts')->default(0);
            $table->string('last_error', 300)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('sent_at')->nullable();

            $table->unique('event_key', 'event_key');
            $table->index(['status', 'created_at'], 'status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_outbox');
    }
};
