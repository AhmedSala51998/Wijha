<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_account_hierarchy');
    }

    public function up(): void
    {
        Schema::create('accounting_account_hierarchy', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->unsignedInteger('account_id');
            $table->unsignedInteger('parent_id')->nullable();
            $table->unsignedTinyInteger('level')->default(1);
            $table->boolean('is_group')->default(0);

            $table->primary('account_id');
            $table->index('parent_id', 'idx_accounting_hierarchy_parent');

            $table->foreign('account_id', 'fk_accounting_hierarchy_account')
                ->references('id')->on('accounting_accounts');
            $table->foreign('parent_id', 'fk_accounting_hierarchy_parent')
                ->references('id')->on('accounting_accounts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_account_hierarchy');
    }
};
