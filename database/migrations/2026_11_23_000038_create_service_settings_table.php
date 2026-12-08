<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('service_settings');
    }

    public function up(): void
    {
        Schema::create('service_settings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->string('setting_key', 64);
            $table->text('setting_value');

            $table->primary('setting_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_settings');
    }
};
