<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('pricing_rules');
    }

    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->unsignedTinyInteger('id');
            $table->decimal('economy_factor', 6, 3)->default('1.000');
            $table->decimal('premium_factor', 6, 3)->default('1.350');
            $table->decimal('business_factor', 6, 3)->default('2.200');
            $table->decimal('first_factor', 6, 3)->default('3.200');
            $table->decimal('child_factor', 6, 3)->default('0.750');
            $table->decimal('infant_factor', 6, 3)->default('0.100');

            $table->primary('id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
