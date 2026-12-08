<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_payments');
    }

    public function up(): void
    {
        Schema::create('fin_payments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->string('kind', 255);
            $table->bigInteger('amount');
            $table->string('reference', 255);
            $table->unsignedBigInteger('journal_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('journal_id', 'fin_payments_journal_id_unique');
            $table->index('invoice_id', 'fin_payments_invoice_id_foreign');

            $table->foreign('invoice_id', 'fin_payments_invoice_id_foreign')
                ->references('id')->on('fin_invoices');
            $table->foreign('journal_id', 'fin_payments_journal_id_foreign')
                ->references('id')->on('fin_journals');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_payments');
    }
};
