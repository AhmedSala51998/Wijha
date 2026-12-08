<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('accounting_settings')) {
            foreach ([
                ['seller_address_en', 250],
                ['seller_city_en', 100],
            ] as [$column, $length]) {
                if (! Schema::hasColumn('accounting_settings', $column)) {
                    Schema::table('accounting_settings', static function (Blueprint $table) use ($column, $length): void {
                        $table->string($column, $length)->default('');
                    });
                }
            }

            $settings = DB::table('accounting_settings')->where('id', 1)->first();
            if ($settings) {
                $addressEn = trim((string) ($settings->seller_address_en ?? ''));
                $cityEn = trim((string) ($settings->seller_city_en ?? ''));
                $addressEn = $addressEn !== '' ? $addressEn : $this->englishLocation((string) ($settings->seller_address ?? ''));
                $cityEn = $cityEn !== '' ? $cityEn : $this->englishLocation((string) ($settings->seller_city ?? ''));
                DB::table('accounting_settings')->where('id', 1)->update([
                    'seller_address_en' => $addressEn,
                    'seller_city_en' => $cityEn,
                ]);
            }
        }

        if (Schema::hasTable('accounting_invoices')) {
            foreach ([
                ['seller_address_en', 250],
                ['seller_city_en', 100],
            ] as [$column, $length]) {
                if (! Schema::hasColumn('accounting_invoices', $column)) {
                    Schema::table('accounting_invoices', static function (Blueprint $table) use ($column, $length): void {
                        $table->string($column, $length)->nullable();
                    });
                }
            }

            DB::table('accounting_invoices')
                ->select('id', 'seller_address', 'seller_city', 'seller_address_en', 'seller_city_en')
                ->orderBy('id')
                ->chunkById(200, function ($invoices): void {
                    foreach ($invoices as $invoice) {
                        $addressEn = trim((string) ($invoice->seller_address_en ?? ''));
                        $cityEn = trim((string) ($invoice->seller_city_en ?? ''));
                        $addressEn = $addressEn !== '' ? $addressEn : $this->englishLocation((string) ($invoice->seller_address ?? ''));
                        $cityEn = $cityEn !== '' ? $cityEn : $this->englishLocation((string) ($invoice->seller_city ?? ''));
                        DB::table('accounting_invoices')->where('id', $invoice->id)->update([
                            'seller_address_en' => $addressEn !== '' ? $addressEn : null,
                            'seller_city_en' => $cityEn !== '' ? $cityEn : null,
                        ]);
                    }
                });
        }
    }

    private function englishLocation(string $value): string
    {
        $value = trim($value);
        $translations = [
            'حي الملز' => 'Al Malaz District',
            'الملز' => 'Al Malaz',
            'الرياض' => 'Riyadh',
            'جدة' => 'Jeddah',
            'مكة المكرمة' => 'Makkah',
            'مكة' => 'Makkah',
            'المدينة المنورة' => 'Madinah',
            'المدينة' => 'Madinah',
            'الدمام' => 'Dammam',
            'الخبر' => 'Al Khobar',
            'الظهران' => 'Dhahran',
            'الطائف' => 'Taif',
            'أبها' => 'Abha',
            'تبوك' => 'Tabuk',
            'بريدة' => 'Buraydah',
            'ينبع' => 'Yanbu',
            'حائل' => 'Hail',
            'جازان' => 'Jazan',
        ];

        return trim(str_replace(array_keys($translations), array_values($translations), $value));
    }

    public function down(): void
    {
        // Keep translated snapshots to avoid losing entered company location details.
    }
};
