<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_fixed_assets');
    }

    public function up(): void
    {
        Schema::table('accounting_fixed_assets', function (Blueprint $table): void {
            if (! Schema::hasColumn('accounting_fixed_assets', 'in_service_date')) {
                $table->date('in_service_date')->nullable()->after('acquisition_date');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'depreciation_method')) {
                $table->string('depreciation_method', 24)->default('straight_line')->after('useful_life_months');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'declining_rate')) {
                $table->decimal('declining_rate', 6, 3)->nullable()->after('depreciation_method');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'depreciation_start_date')) {
                $table->date('depreciation_start_date')->nullable()->after('declining_rate');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'asset_code')) {
                $table->string('asset_code', 80)->nullable()->after('asset_name');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'serial_number')) {
                $table->string('serial_number', 120)->nullable()->after('asset_code');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'location')) {
                $table->string('location', 190)->nullable()->after('serial_number');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'purchase_entry_id')) {
                $table->unsignedBigInteger('purchase_entry_id')->nullable()->after('depreciation_expense_account_id');
                $table->index('purchase_entry_id', 'idx_accounting_asset_purchase_entry');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'current_basis')) {
                $table->decimal('current_basis', 12, 2)->nullable()->after('cost');
            }
            if (! Schema::hasColumn('accounting_fixed_assets', 'disposed_at')) {
                $table->date('disposed_at')->nullable()->after('active');
            }
        });

        if (! Schema::hasTable('accounting_asset_operations')) {
            Schema::create('accounting_asset_operations', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('asset_id');
                $table->string('operation_type', 20);
                $table->date('operation_date');
                $table->decimal('amount', 12, 2)->default('0.00');
                $table->unsignedBigInteger('entry_id');
                $table->string('notes', 250)->nullable();
                $table->string('created_by', 190);
                $table->timestamp('created_at')->useCurrent();
                $table->unique('entry_id', 'uq_accounting_asset_operation_entry');
                $table->index(['asset_id', 'operation_date'], 'idx_accounting_asset_operations');
                $table->foreign('asset_id', 'fk_accounting_asset_operation_asset')
                    ->references('id')->on('accounting_fixed_assets');
                $table->foreign('entry_id', 'fk_accounting_asset_operation_entry')
                    ->references('id')->on('accounting_entries');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_asset_operations');
        if (Schema::hasTable('accounting_fixed_assets')) {
            Schema::table('accounting_fixed_assets', function (Blueprint $table): void {
                if (Schema::hasColumn('accounting_fixed_assets', 'purchase_entry_id')) {
                    $table->dropIndex('idx_accounting_asset_purchase_entry');
                }
                foreach (['in_service_date', 'depreciation_method', 'declining_rate', 'depreciation_start_date', 'asset_code', 'serial_number', 'location', 'purchase_entry_id', 'disposed_at', 'current_basis'] as $column) {
                    if (Schema::hasColumn('accounting_fixed_assets', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
