<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('baggage_rates');
    }

    public function up(): void
    {
        Schema::create('baggage_rates', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedInteger('offer_id');
            $table->decimal('bag_price', 10, 2)->default('100.00');
            $table->decimal('kg_price', 10, 2)->default('20.00');
            $table->unsignedSmallInteger('bag_weight')->default(23);
            $table->unsignedTinyInteger('max_bags')->default(2);
            $table->unsignedSmallInteger('max_kilos')->default(20);

            $table->primary('offer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baggage_rates');
    }
};
