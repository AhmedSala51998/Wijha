<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('accounting_supplier_payments')) {
            return;
        }
        Schema::create('accounting_supplier_payments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('cash_account_id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedBigInteger('voucher_id')->nullable();
            $table->string('payment_method', 30)->default('unspecified');
            $table->string('reference', 100)->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();
            $table->unique('entry_id', 'uq_accounting_supplier_payment_entry');
            $table->index(['invoice_id', 'payment_date'], 'idx_accounting_supplier_payment_invoice');
            $table->foreign('invoice_id', 'fk_accounting_supplier_payment_invoice')
                ->references('id')->on('accounting_invoices');
            $table->foreign('cash_account_id', 'fk_accounting_supplier_payment_cash')
                ->references('id')->on('accounting_accounts');
            $table->foreign('entry_id', 'fk_accounting_supplier_payment_entry')
                ->references('id')->on('accounting_entries');
            $table->foreign('voucher_id', 'fk_accounting_supplier_payment_voucher')
                ->references('id')->on('accounting_vouchers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_supplier_payments');
    }
};
