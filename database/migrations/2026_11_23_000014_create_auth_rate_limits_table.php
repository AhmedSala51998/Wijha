<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('auth_rate_limits');
    }

    public function up(): void
    {
        Schema::create('auth_rate_limits', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->char('bucket_key', 64);
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedBigInteger('window_start');

            $table->primary('bucket_key');
            $table->index('window_start', 'window_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_rate_limits');
    }
};
