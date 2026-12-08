<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_payroll_runs');
    }

    public function up(): void
    {
        Schema::create('accounting_payroll_runs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->date('period_month');
            $table->date('payment_date');
            $table->decimal('total_amount', 12, 2);
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('period_month', 'uq_accounting_payroll_month');
            $table->unique('entry_id', 'uq_accounting_payroll_entry');

            $table->foreign('entry_id', 'fk_accounting_payroll_entry')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_payroll_runs');
    }
};
