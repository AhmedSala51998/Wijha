<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('support_messages');
    }

    public function up(): void
    {
        Schema::create('support_messages', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('ticket_id');
            $table->string('sender', 10);
            $table->text('body');
            $table->dateTime('created_at')->useCurrent();

            $table->index(['ticket_id', 'id'], 'ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
    }
};
