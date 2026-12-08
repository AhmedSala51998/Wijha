<?php

use App\Services\AccountingVoucherRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('accounting_entries')
            && Schema::hasTable('accounting_lines')
            && Schema::hasTable('accounting_vouchers')
            && Schema::hasTable('accounting_invoices');
    }

    public function up(): void
    {
        if (! $this->shouldRun()) {
            return;
        }

        if (! Schema::hasColumn('accounting_entries', 'description_en')) {
            Schema::table('accounting_entries', function (Blueprint $table): void {
                $table->text('description_en')->nullable();
            });
        }
        if (! Schema::hasColumn('accounting_vouchers', 'description_en')) {
            Schema::table('accounting_vouchers', function (Blueprint $table): void {
                $table->text('description_en')->nullable();
            });
        }
        if (! Schema::hasColumn('accounting_lines', 'line_description_en')) {
            Schema::table('accounting_lines', function (Blueprint $table): void {
                $table->text('line_description_en')->nullable();
            });
        }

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
                    $descriptionEn = AccountingVoucherRegistry::invoiceSettlementDescription(
                        $invoice,
                        (string) $row->voucher_type,
                        (float) $row->amount,
                        (string) $row->payment_method,
                        $row->external_reference,
                        'en',
                    );

                    DB::table('accounting_entries')->where('id', $row->entry_id)->update([
                        'description' => $description,
                        'description_en' => $descriptionEn,
                    ]);
                    DB::table('accounting_vouchers')->where('id', $row->voucher_id)->update([
                        'description' => $description,
                        'description_en' => $descriptionEn,
                    ]);
                    DB::table('accounting_lines')->where('entry_id', $row->entry_id)->update([
                        'line_description' => $description,
                        'line_description_en' => $descriptionEn,
                    ]);
                }
            }, 'v.id', 'voucher_id');
    }

    public function down(): void
    {
        if (Schema::hasColumn('accounting_entries', 'description_en')) {
            Schema::table('accounting_entries', fn (Blueprint $table) => $table->dropColumn('description_en'));
        }
        if (Schema::hasColumn('accounting_vouchers', 'description_en')) {
            Schema::table('accounting_vouchers', fn (Blueprint $table) => $table->dropColumn('description_en'));
        }
        if (Schema::hasColumn('accounting_lines', 'line_description_en')) {
            Schema::table('accounting_lines', fn (Blueprint $table) => $table->dropColumn('line_description_en'));
        }
    }
};
