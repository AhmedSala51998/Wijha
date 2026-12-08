<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_asset_depreciations');
    }

    public function up(): void
    {
        Schema::create('accounting_asset_depreciations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('asset_id');
            $table->date('depreciation_month');
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('entry_id');
            $table->string('created_by', 190);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['asset_id', 'depreciation_month'], 'uq_accounting_asset_month');
            $table->unique('entry_id', 'uq_accounting_asset_depreciation_entry');

            $table->foreign('asset_id', 'fk_accounting_depreciation_asset')
                ->references('id')->on('accounting_fixed_assets');
            $table->foreign('entry_id', 'fk_accounting_depreciation_entry')
                ->references('id')->on('accounting_entries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_asset_depreciations');
    }
};
