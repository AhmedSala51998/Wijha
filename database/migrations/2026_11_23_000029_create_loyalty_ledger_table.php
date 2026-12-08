<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('loyalty_ledger');
    }

    public function up(): void
    {
        Schema::create('loyalty_ledger', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('event_key', 100);
            $table->integer('points');
            $table->string('details', 190);
            $table->dateTime('created_at')->useCurrent();

            $table->unique('event_key', 'event_key');
            $table->index('user_id', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_ledger');
    }
};
