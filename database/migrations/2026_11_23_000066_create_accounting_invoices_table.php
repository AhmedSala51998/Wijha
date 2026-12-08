<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_invoices');
    }

    public function up(): void
    {
        Schema::create('accounting_invoices', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('invoice_number', 50)->nullable();
            $table->enum('invoice_type', ['sales', 'purchase']);
            $table->enum('document_category', ['tax', 'simplified', 'purchase'])->default('tax');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->date('issue_date');
            $table->unsignedSmallInteger('payment_terms_days')->default(0);
            $table->date('due_date');
            $table->string('counterparty_name', 190);
            $table->string('supplier_name', 190)->nullable();
            $table->enum('service_kind', ['flight', 'hotel'])->nullable();
            $table->decimal('commission_percent', 5, 2)->nullable();
            $table->decimal('supplier_payable_total', 12, 2)->nullable();
            $table->decimal('platform_commission_net', 12, 2)->nullable();
            $table->decimal('platform_commission_vat', 12, 2)->nullable();
            $table->string('counterparty_vat_number', 20)->nullable();
            $table->string('counterparty_address', 250)->nullable();
            $table->string('counterparty_reference', 80)->nullable();
            $table->string('seller_name', 190);
            $table->string('seller_vat_number', 20);
            $table->string('seller_cr_number', 30)->nullable();
            $table->string('seller_address', 250)->nullable();
            $table->string('seller_city', 100)->nullable();
            $table->decimal('standard_vat_rate', 5, 2)->default('15.00');
            $table->decimal('net_total', 12, 2)->default('0.00');
            $table->decimal('vat_total', 12, 2)->default('0.00');
            $table->decimal('grand_total', 12, 2)->default('0.00');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('invoice_number', 'uq_accounting_invoice_number');
            $table->unique('booking_id', 'uq_accounting_invoice_booking');
            $table->index('issue_date', 'idx_accounting_invoice_date');

            $table->foreign('booking_id', 'fk_accounting_invoice_booking')
                ->references('id')->on('bookings');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_invoices');
    }
};
