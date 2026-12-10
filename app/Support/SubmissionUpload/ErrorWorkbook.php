<?php

namespace App\Support\SubmissionUpload;

use App\Support\SubmissionTemplate;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * The rows that failed, as a copy of the upload template: same columns, so the file can be fixed
 * and uploaded again as it is. Two columns are added at the end (ignored on upload) with what is wrong.
 */
class ErrorWorkbook
{
    private const RED = 'FFC7CE';

    public static function fileName(string $kind): string
    {
        return sprintf('ProcurementPlan-%s-Rows-To-Fix-%s.xlsx', ucfirst($kind), now()->format('Y-m-d_His'));
    }

    public static function build(string $kind, Staging $staging, array $reference = []): Spreadsheet
    {
        $spreadsheet = SubmissionTemplate::make($kind, $reference);
        $sheet = $spreadsheet->getSheet(0);

        $headings = SubmissionTemplate::headings($kind);
        $labels = array_map(fn($slug) => strtoupper(str_replace('_', ' ', $slug)), $headings);

        $messageColumn = count($headings) + 1;
        $rowColumn = count($headings) + 2;
        $codeColumn = 2; // the second template column is always the code, kept as text

        foreach ([$messageColumn => ['ERROR MESSAGES', 80], $rowColumn => ['ROW IN YOUR FILE', 18]] as $column => [$title, $width]) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $sheet->setCellValue($letter . '1', $title);
            $sheet->getColumnDimension($letter)->setWidth($width);
            $sheet->getStyle($letter . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B02A37']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }

        $line = 2;
        $offset = 0;

        do {
            [$rows, $offset] = $staging->read('errors.jsonl', $offset, 500);

            foreach ($rows as $row) {
                foreach ($row['raw'] as $index => $value) {
                    if ($value === null) {
                        continue;
                    }

                    $cell = Coordinate::stringFromColumnIndex($index + 1) . $line;

                    // Always typed: text starting with "=" must stay text, not become a formula
                    if (($index + 1) !== $codeColumn && (is_int($value) || is_float($value))) {
                        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                    } else {
                        $sheet->setCellValueExplicit($cell, (string)$value, DataType::TYPE_STRING);
                    }
                }

                $messages = [];
                foreach ($row['e'] as $error) {
                    $messages[] = $error['c'] . ': ' . $error['m'];

                    $position = array_search($error['c'], $labels, true);
                    if ($position !== false) {
                        $sheet->getStyle(Coordinate::stringFromColumnIndex($position + 1) . $line)
                            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::RED);
                    }
                }

                $messageCell = Coordinate::stringFromColumnIndex($messageColumn) . $line;
                $sheet->setCellValueExplicit($messageCell, implode("\n", $messages), DataType::TYPE_STRING);
                $sheet->getStyle($messageCell)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($rowColumn) . $line, (int)$row['n'], DataType::TYPE_NUMERIC);

                $line++;
            }
        } while (count($rows) === 500);

        $sheet->freezePane('A2');
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
