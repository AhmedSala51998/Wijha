<?php

namespace App\Imports;

use DomainException;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

final class BankStatementImport implements WithEvents, WithMultipleSheets
{
    public array $rows = [];

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function registerEvents(): array
    {
        return [BeforeSheet::class => $this->readRows(...)];
    }

    private function readRows(BeforeSheet $event): void
    {
        $sheet = $event->sheet->getDelegate();
        $lines = [];

        foreach ($sheet->getCoordinates() as $address) {
            $cell = $sheet->getCell($address);
            $value = $cell->getValue();
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                $value = $cell->getOldCalculatedValue();
            }
            if (trim((string) $value) === '') {
                continue;
            }
            $format = $cell->getStyle()->getNumberFormat()->getFormatCode();
            $formatId = NumberFormat::builtInFormatCodeIndex($format);
            if (is_numeric($value) && in_array($formatId, [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47],
                true)) {
                $value = gmdate('Y-m-d', (int) round(((float) $value - 25569) * 86400));
            }

            $index = Coordinate::columnIndexFromString($cell->getColumn()) - 1;
            $lines[$cell->getRow()][$index] = (string) $value;
            if (count($lines) > 5001) {
                throw new DomainException('الحد الأقصى للاستيراد 5000 حركة.');
            }
        }

        $this->rows = array_values($lines);
    }
}
