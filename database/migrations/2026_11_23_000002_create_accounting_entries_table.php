<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_entries');
    }

    public function up(): void
    {
        Schema::create('accounting_entries', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->date('entry_date');
            $table->string('description', 250);
            $table->enum('source_type', ['booking', 'receipt', 'payment', 'expense', 'manual', 'invoice_sale', 'invoice_purchase', 'settlement', 'reversal', 'invoice_credit', 'invoice_debit', 'fx_revaluation', 'asset_depreciation', 'payroll'])->default('manual');
            $table->string('source_id', 100)->nullable();
            $table->string('supplier', 190)->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();
            $table->char('currency_code', 3)->default('SAR');
            $table->decimal('exchange_rate', 18, 8)->default('1.00000000');

            $table->unique(['source_type', 'source_id'], 'uq_accounting_entries_source');
            $table->index('entry_date', 'idx_accounting_entries_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_entries');
    }
};
