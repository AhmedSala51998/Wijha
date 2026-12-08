<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_accounts');
    }

    public function up(): void
    {
        Schema::create('fin_accounts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('code', 12);
            $table->string('name', 255);
            $table->string('type', 255);
            $table->string('parent_code', 12)->nullable();
            $table->boolean('postable')->default(1);
            $table->boolean('cash')->default(0);

            $table->primary('code');
            $table->index('parent_code', 'fin_accounts_parent_code_foreign');

            $table->foreign('parent_code', 'fin_accounts_parent_code_foreign')
                ->references('code')->on('fin_accounts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_accounts');
    }
};
