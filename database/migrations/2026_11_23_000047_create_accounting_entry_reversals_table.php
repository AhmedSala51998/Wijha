<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_entry_reversals');
    }

    public function up(): void
    {
        Schema::create('accounting_entry_reversals', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->unsignedBigInteger('original_entry_id');
            $table->unsignedBigInteger('reversal_entry_id');
            $table->string('reversal_reason', 250);
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->primary('original_entry_id');
            $table->unique('reversal_entry_id', 'uq_accounting_reversal_entry');

            $table->foreign('reversal_entry_id', 'fk_accounting_reversal_copy')
                ->references('id')->on('accounting_entries');
            $table->foreign('original_entry_id', 'fk_accounting_reversal_original')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_entry_reversals');
    }
};
