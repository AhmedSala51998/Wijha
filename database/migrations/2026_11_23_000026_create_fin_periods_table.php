<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_periods');
    }

    public function up(): void
    {
        Schema::create('fin_periods', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('month', 7);
            $table->boolean('closed')->default(0);
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->primary('month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_periods');
    }
};
