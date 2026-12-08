<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ENTRY_TYPES = "'booking','receipt','payment','expense','manual','invoice_sale','invoice_purchase','asset_purchase_invoice','settlement','reversal','invoice_credit','invoice_debit','fx_revaluation','asset_depreciation','payroll'";

    public function up(): void
    {
        DB::statement("ALTER TABLE `accounting_entries` MODIFY `source_type` ENUM(".self::ENTRY_TYPES.") NOT NULL DEFAULT 'manual'");

        DB::statement("UPDATE `accounting_entries` AS e INNER JOIN `accounting_invoices` AS i ON i.`journal_entry_id` = e.`id` SET e.`source_type` = 'asset_purchase_invoice' WHERE e.`source_type` = 'invoice_purchase' AND i.`invoice_type` = 'purchase' AND i.`notes` LIKE 'فاتورة مشتريات لاقتناء الأصل الثابت:%'");
    }

    public function down(): void
    {
        DB::table('accounting_entries')
            ->where('source_type', 'asset_purchase_invoice')
            ->update(['source_type' => 'invoice_purchase']);

        DB::statement("ALTER TABLE `accounting_entries` MODIFY `source_type` ENUM('booking','receipt','payment','expense','manual','invoice_sale','invoice_purchase','settlement','reversal','invoice_credit','invoice_debit','fx_revaluation','asset_depreciation','payroll') NOT NULL DEFAULT 'manual'");
    }
};
