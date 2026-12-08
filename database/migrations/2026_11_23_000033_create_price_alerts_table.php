<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('price_alerts');
    }

    public function up(): void
    {
        Schema::create('price_alerts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('offer_id');
            $table->date('travel_date');
            $table->decimal('target_price', 12, 2);
            $table->tinyInteger('active')->default(1);
            $table->date('last_notified')->nullable();

            $table->index(['user_id', 'active'], 'user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
    }
};
