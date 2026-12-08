<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_party_opening_balances');
    }

    public function up(): void
    {
        Schema::create('accounting_party_opening_balances', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->enum('party_type', ['customer', 'supplier']);
            $table->string('party_name', 190);
            $table->date('opening_date');
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('description', 250);
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('entry_id', 'uq_accounting_opening_entry');
            $table->unique('booking_id', 'uq_accounting_opening_booking');
            $table->index(['party_type', 'party_name', 'opening_date'], 'idx_accounting_opening_party');

            $table->foreign('booking_id', 'fk_accounting_opening_booking')
                ->references('id')->on('bookings');
            $table->foreign('entry_id', 'fk_accounting_opening_entry')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_party_opening_balances');
    }
};
