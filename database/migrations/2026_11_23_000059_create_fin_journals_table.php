<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_journals');
    }

    public function up(): void
    {
        Schema::create('fin_journals', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->string('reference', 255);
            $table->date('date');
            $table->string('description', 255);
            $table->string('cash_flow', 255)->default('operating');
            $table->string('currency', 3)->default('SAR');
            $table->string('key', 255);
            $table->string('payload_hash', 64);
            $table->unsignedBigInteger('actor_id');
            $table->unsignedBigInteger('reverses_id')->nullable();
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique('reference', 'fin_journals_reference_unique');
            $table->unique('key', 'fin_journals_key_unique');
            $table->unique('reverses_id', 'fin_journals_reverses_id_unique');
            $table->index('actor_id', 'fin_journals_actor_id_foreign');

            $table->foreign('actor_id', 'fin_journals_actor_id_foreign')
                ->references('id')->on('finance_users');
            $table->foreign('reverses_id', 'fin_journals_reverses_id_foreign')
                ->references('id')->on('fin_journals');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_journals');
    }
};
