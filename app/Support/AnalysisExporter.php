<?php

namespace App\Support;

use App\Support\Xlsx\QueryExport;
use App\Support\Xlsx\XlsxWriter;

/**
 * Excel file of analysis findings (SubmissionAnalysis): one row per finding with the reason it was
 * flagged, and a Summary sheet saying which plan and filters it came from.
 */
class AnalysisExporter
{
    /**
     * @param array<int, array<string, mixed>> $items findings, as SubmissionAnalysis returns them
     * @param array<int, array{0: string, 1?: mixed, 2?: bool}> $summary label / value rows of the Summary sheet
     * @return string path of the file; the caller deletes it
     */
    public static function write(array $items, string $sheetName, array $summary): string
    {
        $columns = [
            ['Check', XlsxWriter::TEXT, 24],
            ['Severity', XlsxWriter::TEXT, 10],
            ['Type', XlsxWriter::TEXT, 10],
            ['Code', XlsxWriter::TEXT, 16],
            ['Description', XlsxWriter::TEXT, 44],
            ['Business unit code', XlsxWriter::TEXT, 14],
            ['Business unit name', XlsxWriter::TEXT, 28],
            ['Directorate', XlsxWriter::TEXT, 30],
            ['Quantity', XlsxWriter::NUMBER, 12],
            ['Unit cost (ZMW)', XlsxWriter::MONEY, 18],
            ['Budget amount (ZMW)', XlsxWriter::MONEY, 22],
            ['Reference', XlsxWriter::TEXT, 34],
            ['Why it was flagged', XlsxWriter::TEXT, 80],
            ['Uploaded by (staff no.)', XlsxWriter::TEXT, 20],
            ['Uploaded by (name)', XlsxWriter::TEXT, 26],
            ['Uploaded at', XlsxWriter::TEXT, 18],
        ];

        $directory = QueryExport::directory();
        $writer = new XlsxWriter($sheetName, $columns, $directory);
        $output = tempnam($directory, 'sx');

        try {
            foreach ($items as $item) {
                $writer->addRow([
                    SubmissionAnalysis::CHECKS[$item['check']][0] ?? $item['check'],
                    ucfirst((string)$item['severity']),
                    ucfirst((string)$item['kind']),
                    $item['code'],
                    $item['description'],
                    $item['bu'],
                    $item['bu_name'],
                    $item['directorate'],
                    $item['qty'],
                    $item['cost'],
                    $item['budget'],
                    $item['reference'],
                    $item['reason'],
                    $item['by'],
                    $item['by_name'],
                    $item['at'],
                ]);
            }

            $writer->setSummary($summary);
            $writer->save($output);
        } catch (\Throwable $exception) {
            $writer->discard();
            @unlink($output);

            throw $exception;
        }

        return $output;
    }
}
