<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_payroll_settlements');
    }

    public function up(): void
    {
        Schema::create('accounting_payroll_settlements', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('payroll_run_id');
            $table->date('settlement_date');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('cash_account_id');
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('entry_id', 'uq_accounting_payroll_settlement_entry');
            $table->index(['payroll_run_id', 'settlement_date'], 'idx_accounting_payroll_settlement_run');
            $table->index('cash_account_id', 'fk_accounting_payroll_settlement_cash');

            $table->foreign('cash_account_id', 'fk_accounting_payroll_settlement_cash')
                ->references('id')->on('accounting_accounts');
            $table->foreign('entry_id', 'fk_accounting_payroll_settlement_entry')
                ->references('id')->on('accounting_entries');
            $table->foreign('payroll_run_id', 'fk_accounting_payroll_settlement_run')
                ->references('id')->on('accounting_payroll_runs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_payroll_settlements');
    }
};
