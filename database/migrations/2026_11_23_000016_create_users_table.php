<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('users');
    }

    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->string('name', 150);
            $table->string('email', 190);
            $table->string('password_hash', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('email', 'email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
