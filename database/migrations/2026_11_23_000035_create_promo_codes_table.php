<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('promo_codes');
    }

    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->string('code', 30);
            $table->string('discount_type', 10);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('max_discount', 12, 2)->default('0.00');
            $table->decimal('min_total', 12, 2)->default('0.00');
            $table->integer('usage_limit')->default(0);
            $table->integer('per_user_limit')->default(1);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->tinyInteger('active')->default(1);

            $table->primary('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
