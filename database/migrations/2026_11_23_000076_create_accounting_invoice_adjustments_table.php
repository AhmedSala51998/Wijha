<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_invoice_adjustments');
    }

    public function up(): void
    {
        Schema::create('accounting_invoice_adjustments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->string('adjustment_number', 60);
            $table->enum('adjustment_type', ['credit', 'debit']);
            $table->date('adjustment_date');
            $table->string('reason', 250);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('adjustment_number', 'uq_accounting_adjustment_number');
            $table->unique('entry_id', 'uq_accounting_adjustment_entry');
            $table->index(['invoice_id', 'adjustment_date'], 'idx_accounting_adjustment_invoice');

            $table->foreign('entry_id', 'fk_accounting_adjustment_entry')
                ->references('id')->on('accounting_entries');
            $table->foreign('invoice_id', 'fk_accounting_adjustment_invoice')
                ->references('id')->on('accounting_invoices');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_invoice_adjustments');
    }
};
