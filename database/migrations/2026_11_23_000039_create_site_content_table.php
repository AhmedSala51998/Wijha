<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('site_content');
    }

    public function up(): void
    {
        Schema::create('site_content', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->string('content_key', 60);
            $table->text('content_value');

            $table->primary('content_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_content');
    }
};
