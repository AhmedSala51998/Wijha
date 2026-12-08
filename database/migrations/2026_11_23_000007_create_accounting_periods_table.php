<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_periods');
    }

    public function up(): void
    {
        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('period_state', ['open', 'closed'])->default('open');
            $table->string('note', 250)->nullable();
            $table->string('closed_by', 190)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('reopened_by', 190)->nullable();
            $table->dateTime('reopened_at')->nullable();

            $table->unique('period_start', 'uq_accounting_period_start');
            $table->index(['period_start', 'period_end', 'period_state'], 'idx_accounting_period_range');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};
