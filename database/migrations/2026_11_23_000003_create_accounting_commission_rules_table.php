<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_commission_rules');
    }

    public function up(): void
    {
        Schema::create('accounting_commission_rules', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->enum('service_kind', ['flight', 'hotel']);
            $table->string('supplier_name', 190)->nullable();
            $table->decimal('commission_percent', 5, 2);
            $table->boolean('active')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['service_kind', 'active'], 'idx_commission_rule_lookup');
            $table->index('supplier_name', 'idx_commission_rule_supplier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_commission_rules');
    }
};
