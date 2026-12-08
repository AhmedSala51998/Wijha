<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_currencies');
    }

    public function up(): void
    {
        Schema::create('accounting_currencies', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->char('currency_code', 3);
            $table->string('name_ar', 80);
            $table->boolean('active')->default(1);
            $table->text('name_en')->nullable();

            $table->primary('currency_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_currencies');
    }
};
