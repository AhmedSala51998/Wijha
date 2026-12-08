<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->correctLocations('accounting_settings');
        $this->correctLocations('accounting_invoices');
    }

    private function correctLocations(string $table): void
    {
        if (! Schema::hasTable($table)
            || ! Schema::hasColumn($table, 'seller_address')
            || ! Schema::hasColumn($table, 'seller_city')
            || ! Schema::hasColumn($table, 'seller_address_en')
            || ! Schema::hasColumn($table, 'seller_city_en')) {
            return;
        }

        $query = DB::table($table)->select(
            'id', 'seller_address', 'seller_city', 'seller_address_en', 'seller_city_en'
        );
        if ($table === 'accounting_settings') {
            $query->where('id', 1);
        }

        $query->orderBy('id')->chunkById(200, function ($rows) use ($table): void {
            foreach ($rows as $row) {
                $addressSource = trim((string) ($row->seller_address_en ?? ''))
                    ?: (string) ($row->seller_address ?? '');
                $citySource = trim((string) ($row->seller_city_en ?? ''))
                    ?: (string) ($row->seller_city ?? '');
                $addressEn = $this->englishLocation($addressSource);
                $cityEn = $this->englishLocation($citySource);

                if ($addressEn !== (string) ($row->seller_address_en ?? '')
                    || $cityEn !== (string) ($row->seller_city_en ?? '')) {
                    DB::table($table)->where('id', $row->id)->update([
                        'seller_address_en' => $addressEn !== '' ? $addressEn : ($table === 'accounting_settings' ? '' : null),
                        'seller_city_en' => $cityEn !== '' ? $cityEn : ($table === 'accounting_settings' ? '' : null),
                    ]);
                }
            }
        });
    }

    private function englishLocation(string $value): string
    {
        $translations = [
            'حي الملز' => 'Al Malaz District',
            'الملز' => 'Al Malaz',
            'الرياض' => 'Riyadh',
            'جدة' => 'Jeddah',
            'مكة المكرمة' => 'Makkah',
            'مكة' => 'Makkah',
            'المدينة المنورة' => 'Madinah',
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

        return trim(str_replace(array_keys($translations), array_values($translations), trim($value)));
    }

    public function down(): void
    {
        // Keep corrected English location values.
    }
};
