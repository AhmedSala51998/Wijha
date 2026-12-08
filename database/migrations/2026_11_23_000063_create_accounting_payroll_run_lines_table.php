<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_payroll_run_lines');
    }

    public function up(): void
    {
        Schema::create('accounting_payroll_run_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('payroll_run_id');
            $table->unsignedBigInteger('employee_id');
            $table->decimal('amount', 12, 2);

            $table->unique(['payroll_run_id', 'employee_id'], 'uq_accounting_payroll_employee_month');
            $table->index('employee_id', 'fk_accounting_payroll_line_employee');

            $table->foreign('employee_id', 'fk_accounting_payroll_line_employee')
                ->references('id')->on('accounting_payroll_employees');
            $table->foreign('payroll_run_id', 'fk_accounting_payroll_line_run')
                ->references('id')->on('accounting_payroll_runs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_payroll_run_lines');
    }
};
