<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_invoice_lines');
    }

    public function up(): void
    {
        Schema::create('accounting_invoice_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedSmallInteger('line_number');
            $table->string('description', 250);
            $table->decimal('quantity', 10, 3);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('account_id');
            $table->enum('tax_category', ['standard', 'zero', 'exempt'])->default('standard');
            $table->decimal('tax_rate', 5, 2)->default('15.00');
            $table->decimal('net_amount', 12, 2);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->unsignedInteger('cost_center_id')->nullable();

            $table->unique(['invoice_id', 'line_number'], 'uq_accounting_invoice_line');
            $table->index('account_id', 'idx_accounting_invoice_line_account');
            $table->index('cost_center_id', 'idx_accounting_invoice_line_cost_center');

            $table->foreign('account_id', 'fk_accounting_invoice_line_account')
                ->references('id')->on('accounting_accounts');
            $table->foreign('cost_center_id', 'fk_accounting_invoice_line_cost_center')
                ->references('id')->on('accounting_cost_centers');
            $table->foreign('invoice_id', 'fk_accounting_invoice_line_header')
                ->references('id')->on('accounting_invoices');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_invoice_lines');
    }
};
