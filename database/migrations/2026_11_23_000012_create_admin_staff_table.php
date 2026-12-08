<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('admin_staff');
    }

    public function up(): void
    {
        Schema::create('admin_staff', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->increments('id');
            $table->string('name', 150);
            $table->string('email', 190);
            $table->string('password_hash', 255);
            $table->enum('role', ['manager', 'bookings', 'catalog', 'accounting', 'viewer'])->default('viewer');
            $table->tinyInteger('active')->default(1);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('email', 'email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_staff');
    }
};
