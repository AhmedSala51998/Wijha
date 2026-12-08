<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('admin_permission_setup');
    }

    public function up(): void
    {
        Schema::create('admin_permission_setup', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('setup_key', 80);
            $table->timestamp('completed_at')->useCurrent();

            $table->primary('setup_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_permission_setup');
    }
};
