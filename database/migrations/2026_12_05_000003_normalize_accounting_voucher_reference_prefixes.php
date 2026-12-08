<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_vouchers');
    }

    public function up(): void
    {
        if (! Schema::hasTable('accounting_vouchers')) {
            return;
        }

        DB::table('accounting_vouchers')
            ->where(function ($query): void {
                $query->where('reference_number', 'like', 'قبض-%')
                    ->orWhere('reference_number', 'like', 'صرف-%');
            })
            ->orderBy('id')
            ->get(['id', 'voucher_type', 'voucher_date'])
            ->each(static function (object $voucher): void {
                $prefix = $voucher->voucher_type === 'receipt' ? 'RCV' : 'PAY';
                DB::table('accounting_vouchers')->where('id', $voucher->id)->update([
                    'reference_number' => $prefix.'-'.substr((string) $voucher->voucher_date, 0, 4)
                        .'-'.str_pad((string) $voucher->id, 6, '0', STR_PAD_LEFT),
                ]);
            });
    }

    public function down(): void
    {
        // Reference numbers are permanent document identifiers and are not reverted.
    }
};
