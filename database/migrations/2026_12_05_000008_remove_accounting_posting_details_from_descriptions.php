<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MARKERS = [
        'تفاصيل الترحيل المحاسبي:',
        'Accounting posting details:',
    ];

    public function up(): void
    {
        foreach ([
            ['accounting_entries', 'description'],
            ['accounting_entries', 'description_en'],
            ['accounting_vouchers', 'description'],
            ['accounting_vouchers', 'description_en'],
            ['accounting_lines', 'line_description'],
            ['accounting_lines', 'line_description_en'],
        ] as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)
                ->whereNotNull($column)
                ->where(function ($query) use ($column): void {
                    foreach (self::MARKERS as $marker) {
                        $query->orWhere($column, 'like', '%'.$marker.'%');
                    }
                })
                ->select(['id', $column])
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $column): void {
                    foreach ($rows as $row) {
                        $description = (string) $row->{$column};
                        $position = false;

                        foreach (self::MARKERS as $marker) {
                            $found = mb_stripos($description, $marker);
                            if ($found !== false && ($position === false || $found < $position)) {
                                $position = $found;
                            }
                        }

                        if ($position === false) {
                            continue;
                        }

                        $clean = rtrim(mb_substr($description, 0, $position), " \t\n\r\0\x0B.;،؛-*_");
                        DB::table($table)->where('id', $row->id)->update([$column => $clean !== '' ? $clean : null]);
                    }
                });
        }
    }

    public function down(): void
    {
        // Removed text is intentionally not restored; it duplicated journal posting details.
    }
};
