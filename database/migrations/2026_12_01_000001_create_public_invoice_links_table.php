<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('public_invoice_links');
    }

    public function up(): void
    {
        Schema::create('public_invoice_links', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->char('public_slug', 48)->unique('uq_public_invoice_slug');
            $table->unsignedBigInteger('booking_id')->nullable()->unique('uq_public_invoice_booking');
            $table->unsignedBigInteger('invoice_id')->nullable()->unique('uq_public_invoice_invoice');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('booking_id', 'fk_public_invoice_booking')
                ->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('invoice_id', 'fk_public_invoice_accounting_invoice')
                ->references('id')->on('accounting_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_invoice_links');
    }
};
