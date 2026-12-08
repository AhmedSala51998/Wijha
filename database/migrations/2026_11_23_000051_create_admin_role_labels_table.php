<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('admin_role_labels');
    }

    public function up(): void
    {
        Schema::create('admin_role_labels', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->unsignedBigInteger('role_id');
            $table->string('name_ar', 100);
            $table->string('name_en', 100);

            $table->primary('role_id');

            $table->foreign('role_id', 'admin_role_labels_role_id_foreign')
                ->references('id')->on('roles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_role_labels');
    }
};
