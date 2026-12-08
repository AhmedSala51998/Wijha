<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('saved_travelers');
    }

    public function up(): void
    {
        Schema::create('saved_travelers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('full_name', 150);
            $table->string('nationality', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('passport_encrypted')->nullable();
            $table->date('passport_expiry')->nullable();

            $table->index('user_id', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_travelers');
    }
};
