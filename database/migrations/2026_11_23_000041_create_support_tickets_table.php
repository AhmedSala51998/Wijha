<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('support_tickets');
    }

    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('subject', 160);
            $table->string('status', 20)->default('open');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent();

            $table->index(['user_id', 'updated_at'], 'user_id');
            $table->index(['status', 'updated_at'], 'status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
