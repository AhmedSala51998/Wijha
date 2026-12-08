<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ReportExport implements WithEvents, WithTitle
{
    private const NUMBER_FORMAT = '#,##0.00;[Red]-#,##0.00';

    public function __construct(
        private readonly string $name,
        private readonly string $subtitle,
        private readonly array $headers,
        private readonly array $rows,
        private readonly array $numericColumns,
        private readonly bool $hasTotals,
    ) {}

    public function title(): string
    {
        return mb_substr($this->name ?: 'التقرير', 0, 31);
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => $this->writeSheet(...)];
    }

    private function writeSheet(AfterSheet $event): void
    {
        $sheet = $event->sheet->getDelegate();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);
        $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($this->headers)));
        $lastRow = count($this->rows) + 3;

        $sheet->setRightToLeft(true);
        $sheet->setShowGridlines(false);
        $sheet->freezePane('A4');
        $sheet->setAutoFilter("A3:{$lastColumn}{$lastRow}");
        $sheet->getDefaultRowDimension()->setRowHeight(18);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValueExplicit('A1', $this->title(), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', $this->subtitle, DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FF123B50');
        $headerRange = "A3:{$lastColumn}3";
        $this->styleBand($sheet, $headerRange, 'FF123B50');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        foreach ($this->headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit($column.'3', (string) $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension($column)->setWidth(max(14, min(34, mb_strlen($header) + 4)));
        }

        foreach ($this->rows as $offset => $row) {
            $row = array_values($row);
            foreach ($this->headers as $index => $header) {
                $address = Coordinate::stringFromColumnIndex($index + 1).($offset + 4);
                $value = $row[$index] ?? '';
                if (in_array($index, $this->numericColumns) && is_numeric($value)) {
                    $value = (float) $value;
                    $sheet->getStyle($address)->getNumberFormat()->setFormatCode(self::NUMBER_FORMAT);
                }
                if ($value === '') {
                    $empty = new RichText;
                    $empty->createText('');
                    $sheet->setCellValueExplicit($address, $empty, DataType::TYPE_INLINE);

                    continue;
                }
                $numeric = is_int($value) || is_float($value);
                $sheet->setCellValueExplicit(
                    $address,
                    $numeric ? $value : (string) $value,
                    $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING,
                );
            }
        }

        if ($this->hasTotals && $this->rows) {
            $range = "A{$lastRow}:{$lastColumn}{$lastRow}";
            $this->styleBand($sheet, $range, 'FFE8F1F4');
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode(self::NUMBER_FORMAT);
        }

        $sheet->getPageMargins()
            ->setLeft(0.25)->setRight(0.25)
            ->setTop(0.5)->setBottom(0.5)
            ->setHeader(0.2)->setFooter(0.2);
    }

    private function styleBand(Worksheet $sheet, string $range, string $color): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FFFFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($color);
    }
}
