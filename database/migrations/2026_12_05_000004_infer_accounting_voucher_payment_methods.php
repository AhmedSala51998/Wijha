<?php

use App\Services\AccountingVoucherRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_vouchers')
            && Schema::hasTable('accounting_accounts')
            && Schema::hasColumn('accounting_vouchers', 'payment_method');
    }

    public function up(): void
    {
        if (! Schema::hasTable('accounting_vouchers')
            || ! Schema::hasTable('accounting_accounts')
            || ! Schema::hasColumn('accounting_vouchers', 'payment_method')) {
            return;
        }

        DB::table('accounting_vouchers as v')
            ->leftJoin('accounting_accounts as a', 'a.id', '=', 'v.cash_account_id')
            ->whereIn('v.voucher_type', ['receipt', 'payment'])
            ->orderBy('v.id')
            ->get([
                'v.id', 'v.payment_method', 'a.code as account_code',
                'a.name_ar as account_name_ar', 'a.name_en as account_name_en',
            ])
            ->each(static function (object $voucher): void {
                $method = AccountingVoucherRegistry::accountPaymentMethod([
                    'code' => $voucher->account_code ?? '',
                    'name_ar' => $voucher->account_name_ar ?? '',
                    'name_en' => $voucher->account_name_en ?? '',
                ], $voucher->payment_method ?? 'unspecified');

                if ($method !== ($voucher->payment_method ?? 'unspecified')) {
                    DB::table('accounting_vouchers')->where('id', $voucher->id)->update([
                        'payment_method' => $method,
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Keep the corrected payment methods; reverting them would lose voucher history.
    }
};
