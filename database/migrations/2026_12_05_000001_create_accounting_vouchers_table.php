<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_vouchers');
    }

    public function up(): void
    {
        if (! Schema::hasTable('accounting_vouchers')) {
            Schema::create('accounting_vouchers', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';
                $table->bigIncrements('id');
                $table->enum('voucher_type', ['receipt', 'payment']);
                $table->string('reference_number', 32)->nullable()->unique('uq_accounting_voucher_reference');
                $table->date('voucher_date');
                $table->string('party_name', 190)->nullable();
                $table->text('description');
                $table->decimal('amount', 14, 2);
                $table->char('currency_code', 3)->default('SAR');
                $table->string('payment_method', 30)->default('unspecified');
                $table->unsignedInteger('cash_account_id')->nullable();
                $table->unsignedBigInteger('invoice_id')->nullable();
                $table->unsignedBigInteger('entry_id');
                $table->string('external_reference', 100)->nullable();
                $table->string('source_kind', 30)->default('manual');
                $table->string('created_by', 190)->nullable();
                $table->timestamps();
                $table->unique('entry_id', 'uq_accounting_voucher_entry');
                $table->index(['voucher_type', 'voucher_date'], 'idx_accounting_vouchers_type_date');
                $table->index('invoice_id', 'idx_accounting_vouchers_invoice');
                $table->foreign('entry_id', 'fk_accounting_voucher_entry')
                    ->references('id')->on('accounting_entries');
                $table->foreign('invoice_id', 'fk_accounting_voucher_invoice')
                    ->references('id')->on('accounting_invoices');
                $table->foreign('cash_account_id', 'fk_accounting_voucher_cash')
                    ->references('id')->on('accounting_accounts');
            });
        }

        // Preserve existing standalone vouchers and invoice settlements with their original journal IDs.
        if (Schema::hasTable('accounting_entries') && Schema::hasTable('accounting_lines')) {
            $rows = DB::table('accounting_entries as e')
                ->leftJoin('accounting_invoice_settlements as s', 's.entry_id', '=', 'e.id')
                ->leftJoin('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->where(function ($query): void {
                    $query->whereIn('e.source_type', ['receipt', 'payment'])
                        ->orWhereIn('s.settlement_kind', ['receipt', 'payment']);
                })
                ->groupBy('e.id', 'e.entry_date', 'e.description', 'e.source_type', 'e.supplier', 'e.created_by',
                    's.settlement_kind', 's.amount', 's.cash_account_id', 's.invoice_id', 's.reference')
                ->select('e.id', 'e.entry_date', 'e.description', 'e.source_type', 'e.supplier', 'e.created_by',
                    's.settlement_kind', 's.amount as settlement_amount', 's.cash_account_id',
                    's.invoice_id', 's.reference')
                ->selectRaw('COALESCE(s.amount, SUM(l.debit), 0) as voucher_amount')
                ->selectRaw('(SELECT cl.account_id FROM accounting_lines cl '
                    .'JOIN accounting_accounts ca ON ca.id=cl.account_id '
                    .'WHERE cl.entry_id=e.id AND ca.code LIKE \'11%\' ORDER BY cl.id LIMIT 1) as detected_cash_id')
                ->orderBy('e.id')
                ->get();

            foreach ($rows as $row) {
                $type = in_array($row->settlement_kind, ['receipt', 'payment'], true)
                    ? $row->settlement_kind
                    : $row->source_type;
                $voucherId = DB::table('accounting_vouchers')->insertGetId([
                    'voucher_type' => $type,
                    'reference_number' => null,
                    'voucher_date' => $row->entry_date,
                    'party_name' => $row->supplier,
                    'description' => $row->description,
                    'amount' => number_format((float) $row->voucher_amount, 2, '.', ''),
                    'currency_code' => 'SAR',
                    'cash_account_id' => $row->cash_account_id ?: $row->detected_cash_id,
                    'invoice_id' => $row->invoice_id,
                    'entry_id' => (int) $row->id,
                    'external_reference' => $row->reference,
                    'source_kind' => $row->settlement_kind ? 'settlement' : 'manual',
                    'created_by' => $row->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $year = substr((string) $row->entry_date, 0, 4);
                $prefix = $type === 'receipt' ? 'RCV' : 'PAY';
                DB::table('accounting_vouchers')->where('id', $voucherId)->update([
                    'reference_number' => $prefix.'-'.$year.'-'.str_pad((string) $voucherId, 6, '0', STR_PAD_LEFT),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_vouchers');
    }
};
