<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments') && ! Schema::hasColumn('payments', 'refund_attempted_at')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->dateTime('refund_attempted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'refund_attempted_at')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->dropColumn('refund_attempted_at');
            });
        }
    }
};
