<?php
/**
 * Excel and CSV export helpers.
 */

namespace App\Helpers;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportHelper {

    public static function exportCsv(array $data, array $headers, string $filename = 'export.csv'): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        // Excel reads this marker as UTF-8, including for names and cities.
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }

    public static function exportExcel(array $data, array $headers, string $filename = 'export.xlsx'): void {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $numericColumns = [];
        foreach (array_values($headers) as $index => $header) {
            $sheet->setCellValueExplicitByColumnAndRow($index + 1, 1, (string)$header, DataType::TYPE_STRING);
            if (preg_match('/\b(id|count|hours|price|amount|revenue|rate|tax|paid|base|final)\b/i', (string)$header)) {
                $numericColumns[$index] = true;
            }
        }
        foreach (array_values($data) as $rowIndex => $row) {
            foreach (array_values($row) as $columnIndex => $value) {
                $cell = $sheet->getCell([$columnIndex + 1, $rowIndex + 2]);
                if (is_int($value) || is_float($value) || (isset($numericColumns[$columnIndex]) && is_numeric($value) && $value !== '')) {
                    $cell->setValueExplicit((float)$value, DataType::TYPE_NUMERIC);
                } else {
                    // Explicit strings prevent customer-provided values from becoming formulas.
                    $cell->setValueExplicit((string)($value ?? ''), DataType::TYPE_STRING);
                }
            }
        }

        $lastColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8C6A2B']],
        ]);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $lastColumn . max(1, count($data) + 1));
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'export.xlsx';
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename = preg_replace('/\.[^.]+$/', '', $filename) . '.xlsx';
        }
        // Stage the ZIP workbook before sending headers so stray buffered page
        // markup can never be prepended to the downloadable file.
        $output = fopen('php://temp/maxmemory:2097152', 'w+b');
        (new Xlsx($spreadsheet))->save($output);
        rewind($output);
        $contentLength = fstat($output)['size'] ?? null;
        while (ob_get_level() > 0) ob_end_clean();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        if ($contentLength !== null) header('Content-Length: ' . $contentLength);
        fpassthru($output);
        fclose($output);
        $spreadsheet->disconnectWorksheets();
        exit;
    }
}
