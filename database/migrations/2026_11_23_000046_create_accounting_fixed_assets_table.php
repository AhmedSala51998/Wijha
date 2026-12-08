<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_fixed_assets');
    }

    public function up(): void
    {
        Schema::create('accounting_fixed_assets', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('asset_name', 190);
            $table->date('acquisition_date');
            $table->decimal('cost', 12, 2);
            $table->unsignedSmallInteger('useful_life_months');
            $table->decimal('residual_value', 12, 2)->default('0.00');
            $table->unsignedInteger('asset_account_id');
            $table->unsignedInteger('accumulated_depreciation_account_id');
            $table->unsignedInteger('depreciation_expense_account_id');
            $table->boolean('active')->default(1);
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['active', 'acquisition_date'], 'idx_accounting_assets_active');
            $table->index('asset_account_id', 'fk_accounting_asset_account');
            $table->index('accumulated_depreciation_account_id', 'fk_accounting_asset_accumulated');
            $table->index('depreciation_expense_account_id', 'fk_accounting_asset_expense');

            $table->foreign('asset_account_id', 'fk_accounting_asset_account')
                ->references('id')->on('accounting_accounts');
            $table->foreign('accumulated_depreciation_account_id', 'fk_accounting_asset_accumulated')
                ->references('id')->on('accounting_accounts');
            $table->foreign('depreciation_expense_account_id', 'fk_accounting_asset_expense')
                ->references('id')->on('accounting_accounts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_fixed_assets');
    }
};
