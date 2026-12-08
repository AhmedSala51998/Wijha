<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_attachments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('entry_id')->nullable()->index();
            $table->unsignedBigInteger('voucher_id')->nullable()->index();
            $table->unsignedBigInteger('invoice_id')->nullable()->index();
            $table->string('stored_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('uploaded_by', 190)->nullable();
            $table->timestamps();

            $table->foreign('entry_id')->references('id')->on('accounting_entries')->nullOnDelete();
            $table->foreign('voucher_id')->references('id')->on('accounting_vouchers')->nullOnDelete();
            $table->foreign('invoice_id')->references('id')->on('accounting_invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_attachments');
    }
};
