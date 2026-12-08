<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('default_fares');
    }

    public function up(): void
    {
        Schema::create('default_fares', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->string('fare_key', 20);
            $table->string('name', 100);
            $table->decimal('extra', 10, 2);
            $table->unsignedSmallInteger('cabin_bag');
            $table->unsignedSmallInteger('checked_bag');
            $table->string('cancel_policy', 180);
            $table->string('change_policy', 180);
            $table->string('seat_policy', 180);
            $table->text('name_en')->nullable();
            $table->text('cancel_policy_en')->nullable();
            $table->text('change_policy_en')->nullable();
            $table->text('seat_policy_en')->nullable();

            $table->primary('fare_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('default_fares');
    }
};
