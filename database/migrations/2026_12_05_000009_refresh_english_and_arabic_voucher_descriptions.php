<?php

use App\Services\AccountingVoucherRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounting_entries')
            || ! Schema::hasTable('accounting_lines')
            || ! Schema::hasTable('accounting_vouchers')
            || ! Schema::hasTable('accounting_invoices')) {
            return;
        }

        foreach ([
            ['accounting_entries', 'description_en'],
            ['accounting_vouchers', 'description_en'],
            ['accounting_lines', 'line_description_en'],
        ] as [$table, $column]) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, static function (Blueprint $blueprint) use ($column): void {
                    $blueprint->text($column)->nullable();
                });
            }
        }

        DB::table('accounting_vouchers as v')
            ->join('accounting_invoices as i', 'i.id', '=', 'v.invoice_id')
            ->whereIn('v.source_kind', ['settlement', 'booking'])
            ->whereIn('v.voucher_type', ['receipt', 'payment'])
            ->select(
                'v.id as voucher_id', 'v.entry_id', 'v.voucher_type', 'v.amount', 'v.payment_method',
                'v.external_reference', 'v.currency_code', 'i.invoice_type', 'i.invoice_number',
                'i.counterparty_name', 'i.grand_total',
            )
            ->orderBy('v.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $invoice = [
                        'invoice_type' => $row->invoice_type,
                        'invoice_number' => $row->invoice_number,
                        'counterparty_name' => $row->counterparty_name,
                        'grand_total' => $row->grand_total,
                        'currency_code' => $row->currency_code,
                    ];
                    $descriptionAr = AccountingVoucherRegistry::invoiceSettlementDescription(
                        $invoice,
                        (string) $row->voucher_type,
                        (float) $row->amount,
                        (string) $row->payment_method,
                        $row->external_reference,
                    );
                    $descriptionEn = AccountingVoucherRegistry::invoiceSettlementDescription(
                        $invoice,
                        (string) $row->voucher_type,
                        (float) $row->amount,
                        (string) $row->payment_method,
                        $row->external_reference,
                        'en',
                    );

                    DB::table('accounting_vouchers')->where('id', $row->voucher_id)->update([
                        'description' => $descriptionAr,
                        'description_en' => $descriptionEn,
                    ]);
                    DB::table('accounting_entries')->where('id', $row->entry_id)->update([
                        'description' => $descriptionAr,
                        'description_en' => $descriptionEn,
                    ]);
                    DB::table('accounting_lines')->where('entry_id', $row->entry_id)->update([
                        'line_description' => $descriptionAr,
                        'line_description_en' => $descriptionEn,
                    ]);
                }
            }, 'v.id', 'voucher_id');
    }

    public function down(): void
    {
        // Keep corrected descriptions; reverting would reintroduce mixed-language text.
    }
};
