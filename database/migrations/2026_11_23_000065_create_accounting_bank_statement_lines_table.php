<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_bank_statement_lines');
    }

    public function up(): void
    {
        Schema::create('accounting_bank_statement_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedInteger('account_id');
            $table->unsignedBigInteger('reconciliation_id')->nullable();
            $table->date('statement_date');
            $table->string('description', 250);
            $table->string('reference', 100)->nullable();
            $table->decimal('signed_amount', 12, 2);
            $table->unsignedBigInteger('matched_line_id')->nullable();
            $table->string('matched_by', 190)->nullable();
            $table->dateTime('matched_at')->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('matched_line_id', 'uq_accounting_bank_match_line');
            $table->index(['account_id', 'statement_date'], 'idx_accounting_bank_statement');
            $table->index(['reconciliation_id', 'statement_date'], 'idx_bank_statement_reconciliation');

            $table->foreign('account_id', 'fk_accounting_bank_account')
                ->references('id')->on('accounting_accounts');
            $table->foreign('matched_line_id', 'fk_accounting_bank_match')
                ->references('id')->on('accounting_lines');
            $table->foreign('reconciliation_id', 'fk_bank_statement_reconciliation')
                ->references('id')->on('accounting_bank_reconciliations');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_bank_statement_lines');
    }
};
