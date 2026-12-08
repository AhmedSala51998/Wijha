<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_audit');
    }

    public function up(): void
    {
        Schema::create('fin_audit', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('actor_id');
            $table->string('action', 255);
            $table->text('details');
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('actor_id', 'fin_audit_actor_id_foreign');

            $table->foreign('actor_id', 'fin_audit_actor_id_foreign')
                ->references('id')->on('finance_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_audit');
    }
};
