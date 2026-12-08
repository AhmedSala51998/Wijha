<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_invoices');
    }

    public function up(): void
    {
        Schema::create('fin_invoices', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('number', 255);
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('segment', 255);
            $table->date('date');
            $table->date('due_date');
            $table->string('description', 255);
            $table->bigInteger('net');
            $table->bigInteger('tax');
            $table->bigInteger('cost');
            $table->string('status', 255)->default('issued');
            $table->unsignedBigInteger('journal_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('number', 'fin_invoices_number_unique');
            $table->unique('journal_id', 'fin_invoices_journal_id_unique');
            $table->index('customer_id', 'fin_invoices_customer_id_foreign');
            $table->index('supplier_id', 'fin_invoices_supplier_id_foreign');
            $table->index('booking_id', 'fin_invoices_booking_id_index');

            $table->foreign('customer_id', 'fin_invoices_customer_id_foreign')
                ->references('id')->on('fin_parties');
            $table->foreign('journal_id', 'fin_invoices_journal_id_foreign')
                ->references('id')->on('fin_journals');
            $table->foreign('supplier_id', 'fin_invoices_supplier_id_foreign')
                ->references('id')->on('fin_parties');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_invoices');
    }
};
