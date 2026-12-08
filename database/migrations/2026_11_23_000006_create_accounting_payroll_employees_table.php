<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_payroll_employees');
    }

    public function up(): void
    {
        Schema::create('accounting_payroll_employees', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('employee_name', 190);
            $table->string('employee_reference', 80)->nullable();
            $table->decimal('monthly_salary', 12, 2);
            $table->boolean('active')->default(1);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['active', 'employee_name'], 'idx_accounting_payroll_employee_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_payroll_employees');
    }
};
