<?php

namespace App\Support;

use App\Models\FundSource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Builds the upload template on the fly, so headings, drop-downs and the list of valid
 * codes can never drift out of step with the import rules.
 *
 * Sheet 1 "Data"         - the only sheet that is imported (headings + validation, no sample rows)
 * Sheet 2 "Instructions" - how to fill it in, with an example row
 * Sheet 3 "Valid Codes"  - source-of-funds and BU / CC reference lists
 */
class SubmissionTemplate
{
    /** Rows covered by drop-downs and entry checks (row 2 downwards). */
    public const DATA_ROWS = 5000;

    private const GREEN = '1E7E34';

    /** The kinds of item one file can hold. The ITEM TYPE column of each row says which one it is. */
    public const KINDS = ['article', 'account', 'project'];

    /** One template for every kind: each row names its own ITEM TYPE and gives the matching CODE. */
    public static function make(array $reference = []): Spreadsheet
    {
        $funds = self::cleanFunds($reference['funds'] ?? []);
        $units = $reference['units'] ?? [];
        $columns = self::columns($funds);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Procurement Plan Upload Template')
            ->setDescription('Generated ' . now()->format('d M Y H:i'));

        self::buildDataSheet($spreadsheet->getActiveSheet(), $columns);
        self::buildInstructionsSheet($spreadsheet->createSheet(), $columns, !empty($units));
        self::buildReferenceSheet($spreadsheet->createSheet(), $funds, $units);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public static function fileName(): string
    {
        return sprintf('ProcurementPlan-Upload-Template-%s.xlsx', now()->format('Y'));
    }

    /**
     * Every heading the import reads, as Laravel Excel slugs them (e.g. "article_code").
     * The column must exist even where a value is optional, because the import reads the key.
     * Single source of truth, also used by the upload pre-check.
     *
     * @return string[]
     */
    public static function headings(): array
    {
        return collect(self::columns([]))
            ->map(fn($c) => Str::slug($c['heading'], '_'))
            ->values()
            ->all();
    }

    /**
     * Column guide shown on the upload page, from the same definition the template uses.
     *
     * @return array<string, array{hint: string, required: bool}>
     */
    public static function columnHints(): array
    {
        return collect(self::columns([]))
            ->mapWithKeys(fn($c) => [$c['heading'] => ['hint' => $c['hint'], 'required' => (bool)$c['required']]])
            ->all();
    }

    /**
     * Reference lists, cached for a few hours. Never throws: if a database is
     * unavailable the template is still produced, just without the lists.
     *
     * @return array{funds?: string[], units?: array<int, array>}
     */
    public static function reference(): array
    {
        try {
            return Cache::remember('submission_template_reference', now()->addHours(6), function () {
                $funds = FundSource::query()->orderBy('name')->pluck('name')->all();

                $units = DB::connection('budget_system')->table('organogram_mapping_view')
                    ->select('bu_code', 'bu_description', 'cc_code', 'cc_description')
                    ->distinct()
                    ->orderBy('bu_code')
                    ->orderBy('cc_code')
                    ->get()
                    ->map(function ($row) {
                        $row = array_change_key_case((array)$row);

                        return [$row['bu_code'] ?? null, $row['bu_description'] ?? null, $row['cc_code'] ?? null, $row['cc_description'] ?? null];
                    })
                    ->all();

                return ['funds' => $funds, 'units' => $units];
            });
        } catch (\Throwable $e) {
            Log::warning('Template reference lists unavailable: ' . $e->getMessage());

            return [];
        }
    }

    // ------------------------------------------------------------------ columns

    private static function columns(array $funds): array
    {
        $year = now()->year;

        $dateRule = [
            'type' => DataValidation::TYPE_DATE,
            'operator' => DataValidation::OPERATOR_BETWEEN,
            'f1' => (string)(int)Date::PHPToExcel(new \DateTime('2000-01-01')),
            'f2' => (string)(int)Date::PHPToExcel(new \DateTime('2100-12-31')),
            'error' => "Enter the date as DD/MM/YYYY, for example 01/04/{$year}.",
            'prompt' => "Date as DD/MM/YYYY, e.g. 01/04/{$year}",
        ];

        $fundList = implode(',', $funds);

        return [
            [
                'heading' => 'ITEM TYPE', 'width' => 14, 'format' => '@', 'required' => true,
                'hint' => 'Choose Article, Account or Project from the drop-down. It decides what the CODE column holds.',
                'example' => 'Article',
                'rule' => [
                    'type' => DataValidation::TYPE_LIST,
                    'operator' => null,
                    'f1' => '"Article,Account,Project"',
                    'f2' => null,
                    'error' => 'Please choose Article, Account or Project.',
                    'prompt' => null,
                ],
            ],
            [
                'heading' => 'PROCUREMENT DESCRIPTION', 'width' => 48, 'format' => null, 'required' => true,
                'hint' => 'Text. What is being procured.',
                'example' => 'Supply of 33kV power transformers',
                'rule' => null,
            ],
            [
                'heading' => 'CODE', 'width' => 18, 'format' => '@', 'required' => true,
                'hint' => 'Entered as text. Article: must exist in the article list. Account: the account code. Project: the project code. '
                    . 'The same item type + BU + CC + Code + Budget Amount cannot be uploaded twice for a plan.',
                'example' => '010101-0115',
                'rule' => null,
            ],
            [
                'heading' => 'SOURCE OF FUNDS', 'width' => 18, 'format' => null, 'required' => true,
                'hint' => 'Choose from the drop-down' . ($funds ? ' (' . implode(', ', $funds) . ').' : '.'),
                'example' => $funds[0] ?? 'ZESCO',
                'rule' => ($fundList !== '' && strlen($fundList) <= 250) ? [
                    'type' => DataValidation::TYPE_LIST,
                    'operator' => null,
                    'f1' => '"' . $fundList . '"',
                    'f2' => null,
                    'error' => 'Please choose a source of funds from the list: ' . implode(', ', $funds) . '.',
                    'prompt' => null,
                ] : null,
            ],
            [
                'heading' => 'QUANTITY', 'width' => 12, 'format' => '0', 'required' => true,
                'hint' => 'Whole number, at least 1.', 'example' => 5,
                'rule' => self::numberRule(DataValidation::TYPE_WHOLE, '1', 'Quantity must be a whole number of 1 or more.'),
            ],
            [
                'heading' => 'UNIT COST', 'width' => 16, 'format' => '#,##0.00', 'required' => true,
                'hint' => 'Number, no currency symbol.', 'example' => 10000,
                'rule' => self::numberRule(DataValidation::TYPE_DECIMAL, '0', 'Unit cost must be a number, with no currency symbol.'),
            ],
            [
                'heading' => 'BUDGET AMOUNT', 'width' => 18, 'format' => '#,##0.00', 'required' => true,
                'hint' => 'Number (articles: at least 1). Not calculated for you: enter Quantity x Unit Cost.',
                'example' => 50000,
                'rule' => self::numberRule(DataValidation::TYPE_DECIMAL, '0', 'Budget amount must be a number.'),
            ],
            [
                'heading' => 'TENDER ADVERTISED AT', 'width' => 22, 'format' => 'dd/mm/yyyy', 'required' => true,
                'hint' => 'Date, DD/MM/YYYY.', 'example' => "01/04/{$year}", 'rule' => $dateRule,
            ],
            [
                'heading' => 'CONTRACT EXECUTION AT', 'width' => 22, 'format' => 'dd/mm/yyyy', 'required' => true,
                'hint' => 'Date, DD/MM/YYYY.', 'example' => "01/07/{$year}", 'rule' => $dateRule,
            ],
            [
                'heading' => 'CONTRACT COMPLETION AT', 'width' => 24, 'format' => 'dd/mm/yyyy', 'required' => true,
                'hint' => 'Date, DD/MM/YYYY.', 'example' => "30/09/{$year}", 'rule' => $dateRule,
            ],
            [
                'heading' => 'DURATION', 'width' => 12, 'format' => '0', 'required' => true,
                'hint' => 'Whole number (contract duration).', 'example' => 90,
                'rule' => self::numberRule(DataValidation::TYPE_WHOLE, '1', 'Duration must be a whole number of 1 or more.'),
            ],
            [
                'heading' => 'BU CODE', 'width' => 12, 'format' => '0', 'required' => true,
                'hint' => 'Number. Must be a valid Business Unit code.', 'example' => 15110,
                'rule' => self::numberRule(DataValidation::TYPE_WHOLE, '1', 'BU code must be a number. See the Valid Codes sheet.'),
            ],
            [
                'heading' => 'CC CODE', 'width' => 12, 'format' => '0', 'required' => true,
                'hint' => 'Number. Must be a valid Cost Centre code.', 'example' => 14456,
                'rule' => self::numberRule(DataValidation::TYPE_WHOLE, '1', 'CC code must be a number. See the Valid Codes sheet.'),
            ],
            [
                'heading' => 'USER DEPARTMENT', 'width' => 26, 'format' => null, 'required' => false,
                'hint' => 'Optional text.', 'example' => 'Distribution', 'rule' => null,
            ],
        ];
    }

    private static function numberRule(int|string $type, string $min, string $error): array
    {
        return [
            'type' => $type,
            'operator' => DataValidation::OPERATOR_GREATERTHANOREQUAL,
            'f1' => $min,
            'f2' => null,
            'error' => $error,
            'prompt' => null,
        ];
    }

    private static function cleanFunds(array $funds): array
    {
        $funds = array_values(array_unique(array_filter(array_map(
            fn($f) => trim(str_replace(',', ' ', (string)$f)),
            $funds
        ))));

        return $funds ?: ['ZESCO', 'LOAN'];
    }

    // ------------------------------------------------------------------ sheets

    private static function buildDataSheet(Worksheet $ws, array $columns): void
    {
        $ws->setTitle('Data');
        $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
        $lastRow = self::DATA_ROWS + 1;

        foreach ($columns as $i => $column) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);

            $ws->setCellValue($letter . '1', $column['heading']);
            $ws->getColumnDimension($letter)->setWidth($column['width']);

            if ($column['format']) {
                // Whole-column format: applies to every row without creating empty cells
                $ws->getStyle("{$letter}:{$letter}")->getNumberFormat()->setFormatCode($column['format']);
            }

            if ($column['rule']) {
                $rule = $column['rule'];
                $validation = new DataValidation();
                $validation->setType($rule['type']);
                $validation->setErrorStyle(DataValidation::STYLE_STOP);
                $validation->setAllowBlank(true);
                $validation->setShowErrorMessage(true);
                $validation->setErrorTitle('Invalid ' . ucwords(strtolower($column['heading'])));
                $validation->setError($rule['error']);
                $validation->setFormula1($rule['f1']);

                if ($rule['type'] === DataValidation::TYPE_LIST) {
                    $validation->setShowDropDown(false); // false = SHOW the in-cell arrow
                }
                if ($rule['operator'] !== null) {
                    $validation->setOperator($rule['operator']);
                }
                if ($rule['f2'] !== null) {
                    $validation->setFormula2($rule['f2']);
                }
                if ($rule['prompt']) {
                    $validation->setShowInputMessage(true);
                    $validation->setPromptTitle($column['heading']);
                    $validation->setPrompt($rule['prompt']);
                }

                $ws->setDataValidation("{$letter}2:{$letter}{$lastRow}", $validation);
            }
        }

        $ws->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $ws->getStyle("A1:{$lastColumn}1")->getNumberFormat()->setFormatCode('General');
        $ws->getRowDimension(1)->setRowHeight(32);
        $ws->freezePane('A2');
    }

    private static function buildInstructionsSheet(Worksheet $ws, array $columns, bool $hasReferenceCodes): void
    {
        $ws->setTitle('Instructions');
        $ws->setCellValue('A1', 'Procurement plan - upload template');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $lines = [
            'Enter your data on the "Data" sheet, starting on row 2. Do not rename, move or delete the header row.',
            'One file can hold articles, accounts and projects together: set ITEM TYPE on every row and put the matching code in CODE.',
            'Every row is saved to the plan (budget year and version) selected in the top bar of the system when you upload the file.',
            'Only the first sheet ("Data") is uploaded. This sheet and "Valid Codes" are for reference and are ignored.',
            'Dates must be entered as DD/MM/YYYY.',
            'Budget Amount is not calculated for you: enter Quantity x Unit Cost.',
            $hasReferenceCodes
                ? 'BU Code and CC Code must exist on the "Valid Codes" sheet.'
                : 'BU Code and CC Code must be valid codes.',
            'Save the file as an Excel Workbook (.xlsx) with no password and the access rights (sensitivity) set to "ZESCO Confidential External", then upload it on the Procurement Plan upload page.',
            'Download a fresh template for each upload so it always matches the current rules.',
        ];
        foreach ($lines as $i => $line) {
            $ws->setCellValue('A' . ($i + 3), ($i + 1) . '. ' . $line);
        }

        $headerRow = count($lines) + 5;
        foreach (['Column', 'Required', 'Rules', 'Example'] as $i => $title) {
            $ws->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $headerRow, $title);
        }
        $ws->getStyle("A{$headerRow}:D{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
        ]);

        $row = $headerRow + 1;
        foreach ($columns as $column) {
            $ws->setCellValue("A{$row}", $column['heading']);
            $ws->setCellValue("B{$row}", $column['required'] ? 'Yes' : 'No');
            $ws->setCellValue("C{$row}", $column['hint']);
            $ws->setCellValueExplicit("D{$row}", (string)$column['example'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }

        $ws->getColumnDimension('A')->setWidth(28);
        $ws->getColumnDimension('B')->setWidth(10);
        $ws->getColumnDimension('C')->setWidth(95);
        $ws->getColumnDimension('D')->setWidth(36);
        $ws->getStyle('C' . ($headerRow + 1) . ':C' . ($row - 1))->getAlignment()->setWrapText(true);
    }

    private static function buildReferenceSheet(Worksheet $ws, array $funds, array $units): void
    {
        $ws->setTitle('Valid Codes');

        $ws->setCellValue('A1', 'SOURCE OF FUNDS');
        foreach ($funds as $i => $fund) {
            $ws->setCellValue('A' . ($i + 2), $fund);
        }
        $ws->getColumnDimension('A')->setWidth(22);

        $lastColumn = 'A';
        if (!empty($units)) {
            foreach (['BU CODE', 'BU NAME', 'CC CODE', 'CC NAME'] as $i => $title) {
                $ws->setCellValue(Coordinate::stringFromColumnIndex($i + 3) . '1', $title);
            }
            $ws->fromArray($units, null, 'C2', true);
            foreach (['C' => 12, 'D' => 45, 'E' => 12, 'F' => 45] as $letter => $width) {
                $ws->getColumnDimension($letter)->setWidth($width);
            }
            $ws->setAutoFilter('C1:F' . (count($units) + 1));
            $lastColumn = 'F';
        }

        $ws->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
        ]);
        $ws->freezePane('A2');
    }
}
