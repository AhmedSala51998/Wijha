<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'provider_checkout_url')) {
                $table->text('provider_checkout_url')->nullable();
            }
            if (! Schema::hasColumn('payments', 'provider_checkout_expires_at')) {
                $table->dateTime('provider_checkout_expires_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table): void {
            if (Schema::hasColumn('payments', 'provider_checkout_expires_at')) {
                $table->dropColumn('provider_checkout_expires_at');
            }
            if (Schema::hasColumn('payments', 'provider_checkout_url')) {
                $table->dropColumn('provider_checkout_url');
            }
        });
    }
};
