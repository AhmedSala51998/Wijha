<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_invoice_settlements');
    }

    public function up(): void
    {
        Schema::create('accounting_invoice_settlements', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->enum('settlement_kind', ['receipt', 'payment', 'refund', 'supplier_refund']);
            $table->date('settlement_date');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('cash_account_id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('entry_id', 'uq_accounting_settlement_entry');
            $table->index(['invoice_id', 'settlement_date'], 'idx_accounting_settlement_invoice');
            $table->index('cash_account_id', 'fk_accounting_settlement_cash');
            $table->index('booking_id', 'idx_accounting_settlement_booking');

            $table->foreign('cash_account_id', 'fk_accounting_settlement_cash')
                ->references('id')->on('accounting_accounts');
            $table->foreign('entry_id', 'fk_accounting_settlement_entry')
                ->references('id')->on('accounting_entries');
            $table->foreign('invoice_id', 'fk_accounting_settlement_invoice')
                ->references('id')->on('accounting_invoices');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_invoice_settlements');
    }
};
