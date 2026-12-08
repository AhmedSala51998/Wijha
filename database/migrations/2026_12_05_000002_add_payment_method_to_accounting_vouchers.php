<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_vouchers')
            && ! Schema::hasColumn('accounting_vouchers', 'payment_method');
    }

    public function up(): void
    {
        if (Schema::hasTable('accounting_vouchers')
            && ! Schema::hasColumn('accounting_vouchers', 'payment_method')) {
            Schema::table('accounting_vouchers', function (Blueprint $table): void {
                $table->string('payment_method', 30)->default('unspecified')->after('currency_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('accounting_vouchers')
            && Schema::hasColumn('accounting_vouchers', 'payment_method')) {
            Schema::table('accounting_vouchers', function (Blueprint $table): void {
                $table->dropColumn('payment_method');
            });
        }
    }
};
