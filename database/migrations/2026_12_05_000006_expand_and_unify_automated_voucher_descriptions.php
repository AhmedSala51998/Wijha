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
            && Schema::hasTable('accounting_entries')
            && Schema::hasTable('accounting_lines')
            && Schema::hasTable('accounting_invoices')
            && Schema::hasColumn('accounting_vouchers', 'description')
            && Schema::hasColumn('accounting_entries', 'description')
            && Schema::hasColumn('accounting_lines', 'line_description');
    }

    public function up(): void
    {
        if (! $this->shouldRun()) {
            return;
        }

        DB::statement('ALTER TABLE accounting_entries MODIFY description TEXT NOT NULL');
        DB::statement('ALTER TABLE accounting_vouchers MODIFY description TEXT NOT NULL');
        DB::statement('ALTER TABLE accounting_lines MODIFY line_description TEXT NULL');

        DB::table('accounting_vouchers as v')
            ->join('accounting_invoices as i', 'i.id', '=', 'v.invoice_id')
            ->whereIn('v.source_kind', ['settlement', 'booking'])
            ->whereIn('v.voucher_type', ['receipt', 'payment'])
            ->select(
                'v.id as voucher_id', 'v.entry_id', 'v.voucher_type', 'v.amount', 'v.payment_method',
                'v.external_reference', 'i.invoice_type', 'i.invoice_number', 'i.counterparty_name',
                'i.grand_total', 'v.currency_code',
            )
            ->orderBy('v.id')
            ->chunkById(100, function ($vouchers): void {
                foreach ($vouchers as $row) {
                    $invoice = [
                        'invoice_type' => $row->invoice_type,
                        'invoice_number' => $row->invoice_number,
                        'counterparty_name' => $row->counterparty_name,
                        'grand_total' => $row->grand_total,
                        'currency_code' => $row->currency_code,
                    ];
                    $description = AccountingVoucherRegistry::invoiceSettlementDescription(
                        $invoice,
                        (string) $row->voucher_type,
                        (float) $row->amount,
                        (string) $row->payment_method,
                        $row->external_reference,
                    );
                    DB::table('accounting_entries')->where('id', $row->entry_id)->update([
                        'description' => $description,
                    ]);
                    DB::table('accounting_vouchers')->where('id', $row->voucher_id)->update([
                        'description' => $description,
                    ]);
                    DB::table('accounting_lines')->where('entry_id', $row->entry_id)->update([
                        'line_description' => $description,
                    ]);
                }
            }, 'v.id', 'voucher_id');
    }

    public function down(): void
    {
        // Intentionally keep the longer descriptions; shrinking columns can truncate saved accounting data.
    }
};
