<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_bank_reconciliations');
    }

    public function up(): void
    {
        Schema::create('accounting_bank_reconciliations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedInteger('account_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('opening_balance', 14, 2);
            $table->decimal('closing_balance', 14, 2);
            $table->enum('reconciliation_status', ['draft', 'completed'])->default('draft');
            $table->decimal('book_opening_balance', 14, 2)->nullable();
            $table->decimal('book_closing_balance', 14, 2)->nullable();
            $table->decimal('outstanding_deposits', 14, 2)->nullable();
            $table->decimal('outstanding_withdrawals', 14, 2)->nullable();
            $table->decimal('adjusted_bank_balance', 14, 2)->nullable();
            $table->decimal('difference_amount', 14, 2)->nullable();
            $table->string('notes', 250)->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();
            $table->string('completed_by', 190)->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->index(['account_id', 'period_start', 'period_end'], 'idx_bankrec_account_period');
            $table->index(['reconciliation_status', 'period_end'], 'idx_bankrec_status');

            $table->foreign('account_id', 'fk_bankrec_account')
                ->references('id')->on('accounting_accounts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_bank_reconciliations');
    }
};
