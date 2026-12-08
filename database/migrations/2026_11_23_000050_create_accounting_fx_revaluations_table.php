<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_fx_revaluations');
    }

    public function up(): void
    {
        Schema::create('accounting_fx_revaluations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->char('currency_code', 3);
            $table->date('revaluation_date');
            $table->decimal('closing_rate', 18, 8);
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['currency_code', 'revaluation_date'], 'uq_accounting_fx_currency_date');
            $table->unique('entry_id', 'uq_accounting_fx_entry');

            $table->foreign('currency_code', 'fk_accounting_fx_currency')
                ->references('currency_code')->on('accounting_currencies');
            $table->foreign('entry_id', 'fk_accounting_fx_entry')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_fx_revaluations');
    }
};
