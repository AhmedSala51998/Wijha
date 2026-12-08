<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('currency_rates');
    }

    public function up(): void
    {
        Schema::create('currency_rates', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->char('code', 3);
            $table->decimal('rate', 14, 6);
            $table->string('label', 80);
            $table->tinyInteger('active')->default(1);
            $table->dateTime('updated_at')->useCurrent();
            $table->text('label_en')->nullable();

            $table->primary('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_rates');
    }
};
