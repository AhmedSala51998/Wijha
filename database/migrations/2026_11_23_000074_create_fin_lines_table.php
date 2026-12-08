<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('fin_lines');
    }

    public function up(): void
    {
        Schema::create('fin_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('journal_id');
            $table->string('account_code', 12);
            $table->unsignedBigInteger('party_id')->nullable();
            $table->string('segment', 255);
            $table->bigInteger('debit')->default(0);
            $table->bigInteger('credit')->default(0);

            $table->index('journal_id', 'fin_lines_journal_id_foreign');
            $table->index('party_id', 'fin_lines_party_id_foreign');
            $table->index(['account_code', 'party_id'], 'fin_lines_account_code_party_id_index');

            $table->foreign('account_code', 'fin_lines_account_code_foreign')
                ->references('code')->on('fin_accounts');
            $table->foreign('journal_id', 'fin_lines_journal_id_foreign')
                ->references('id')->on('fin_journals');
            $table->foreign('party_id', 'fin_lines_party_id_foreign')
                ->references('id')->on('fin_parties');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_lines');
    }
};
