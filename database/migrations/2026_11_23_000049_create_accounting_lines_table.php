<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_lines');
    }

    public function up(): void
    {
        Schema::create('accounting_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedInteger('account_id');
            $table->decimal('debit', 12, 2)->default('0.00');
            $table->decimal('credit', 12, 2)->default('0.00');
            $table->string('line_description', 250)->nullable();
            $table->decimal('foreign_debit', 18, 4)->nullable();
            $table->decimal('foreign_credit', 18, 4)->nullable();
            $table->unsignedInteger('cost_center_id')->nullable();

            $table->index('entry_id', 'idx_accounting_lines_entry');
            $table->index('account_id', 'idx_accounting_lines_account');
            $table->index('cost_center_id', 'idx_accounting_line_cost_center');

            $table->foreign('cost_center_id', 'fk_accounting_line_cost_center')
                ->references('id')->on('accounting_cost_centers');
            $table->foreign('account_id', 'fk_accounting_lines_account')
                ->references('id')->on('accounting_accounts');
            $table->foreign('entry_id', 'fk_accounting_lines_entry')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_lines');
    }
};
