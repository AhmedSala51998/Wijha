<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_bank_reconciliation_matches');
    }

    public function up(): void
    {
        Schema::create('accounting_bank_reconciliation_matches', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->unsignedBigInteger('bank_statement_line_id');
            $table->unsignedBigInteger('accounting_line_id');
            $table->string('created_by', 190);
            $table->timestamp('matched_at')->useCurrent();

            $table->primary(['bank_statement_line_id', 'accounting_line_id']);
            $table->unique('accounting_line_id', 'uq_bankrec_accounting_line');

            $table->foreign('accounting_line_id', 'fk_bankrec_match_ledger')
                ->references('id')->on('accounting_lines');
            $table->foreign('bank_statement_line_id', 'fk_bankrec_match_statement')
                ->references('id')->on('accounting_bank_statement_lines');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_bank_reconciliation_matches');
    }
};
