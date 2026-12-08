<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_cost_centers');
    }

    public function up(): void
    {
        Schema::create('accounting_cost_centers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->string('code', 20);
            $table->string('name_ar', 120);
            $table->boolean('active')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->text('name_en')->nullable();

            $table->unique('code', 'uq_accounting_cost_center_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_cost_centers');
    }
};
