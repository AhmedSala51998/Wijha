<?php

namespace App\Services;

use App\Exports\ReportExport;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Exporter;

#[Scoped]
final class XlsxExportService
{
    public function __construct(
        private readonly Response $response,
        private readonly Exporter $excel,
    ) {}

    public function adminDownloadXlsx(
        string $filename,
        string $sheetName,
        array $headers,
        array $rows,
        array $numericColumns = [],
        string $subtitle = '',
        bool $totalsRow = false,
    ): never {
        $report = new ReportExport(
            $sheetName,
            $subtitle,
            array_values($headers),
            array_values($rows),
            $numericColumns,
            $totalsRow,
        );
        $bytes = $this->excel->raw($report, Excel::XLSX);

        $this->response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->response->headers->set('Content-Disposition', 'attachment; filename="'
                .preg_replace('/[^A-Za-z0-9._-]/', '-', basename($filename))
                .'"');
        $this->response->headers->set('Content-Length', strlen($bytes));
        $this->response->setContent($bytes);
        throw new HttpResponseException($this->response);
    }
}
