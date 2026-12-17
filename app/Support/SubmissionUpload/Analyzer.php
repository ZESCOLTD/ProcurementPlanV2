<?php

namespace App\Support\SubmissionUpload;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Support\BudgetStamp;
use App\Support\Directorates;
use App\Support\SubmissionTemplate;
use DateTime;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Reads an uploaded workbook, checks every row and sorts the rows into "ready" and "has errors",
 * without saving anything. The result is parked in a Staging folder for the preview.
 *
 * The checks are the same as the old direct import (same required fields, same code lookups, same
 * date formats). They run against whole lists of codes at once, so speed does not depend on the
 * number of rows. A "duplicate" is a row with the same item type, BU, CC, code and budget amount as a
 * record already saved for the selected plan, or as another row of the same file.
 *
 * One file can hold articles, accounts and projects: the ITEM TYPE of each row decides which code
 * column it fills and which checks apply. Every row is saved to the plan selected in the top bar,
 * fixed at the moment the file is checked.
 */
class Analyzer
{
    public const MAX_ROWS = 20000;

    /** item type => [submissions column, label used in messages] */
    private const TYPES = [
        'article' => ['article_code', 'Article Code'],
        'account' => ['account_code', 'Account Code'],
        'project' => ['project_code', 'Project Code'],
    ];

    private const PREVIEW_READY = 15;
    private const PREVIEW_DUPLICATES = 15;
    private const PREVIEW_ERRORS = 100;

    private const DATE_FORMATS = ['d/m/Y', 'j F Y', 'j M Y', 'Y-m-d', 'd-m-Y', 'd.m.Y'];

    private Lookups $lookups;

    public function __construct(?Lookups $lookups = null, private readonly ?string $year = null)
    {
        $this->lookups = $lookups ?? (app()->bound(Lookups::class) ? app(Lookups::class) : new DbLookups());
    }

    /**
     * @return array the meta document that was written next to the staged rows
     *
     * @throws UploadProblem
     */
    public function analyse(string $path, string $fileName, Staging $staging, mixed $userId): array
    {
        $rows = $this->read($path);
        // The annual tag comes from the plan selected on the Budget year page (set when the plan was added).
        $year = $this->year ?? BudgetStamp::annualTag();

        // The plan selected on the Budget year page right now. It is fixed here, so what the
        // preview shows is what gets saved even if another tab switches plan before "Upload".
        $stamp = BudgetStamp::current();

        // 1. Everything that can be judged from the row alone
        $buCodes = $ccCodes = $articleCodes = [];

        foreach ($rows as $i => $row) {
            [$norm, $errors] = $this->checkRow($row['cells']);

            $rows[$i]['norm'] = $norm;
            $rows[$i]['errors'] = $errors;

            if ($norm['bu_code'] !== null) {
                $buCodes[$norm['bu_code']] = true;
            }
            if ($norm['cc_code'] !== null) {
                $ccCodes[$norm['cc_code']] = true;
            }
            if ($norm['kind'] === 'article' && $norm['code'] !== null) {
                $articleCodes[$norm['code']] = true;
            }
        }

        // 2. Codes that must exist, looked up in bulk
        // When the reference database is not reachable the code checks are skipped (not failed): the rows
        // are still checked for everything else, and the preview tells the user which codes were not verified.
        $unchecked = [];

        $units = $this->lookup('BU Code', $buCodes, fn($keys) => $this->lookups->businessUnits($keys), $unchecked);
        $centres = $this->lookup('CC Code', $ccCodes, fn($keys) => $this->lookups->costCentres($keys), $unchecked);
        $articles = $this->lookup('Article Code', $articleCodes, fn($keys) => $this->lookups->articles($keys), $unchecked);

        $ready = [];

        foreach ($rows as $i => $row) {
            $norm = $row['norm'];
            $errors = $row['errors'];

            if ($norm['bu_code'] !== null && $units !== null && !array_key_exists($norm['bu_code'], $units)) {
                $errors[] = $this->error('bu_code', "BU Code {$norm['bu_code']} was not found. Use a code from the Valid Codes sheet of the template.", $row['cells']);
            }
            if ($norm['cc_code'] !== null && $centres !== null && !array_key_exists($norm['cc_code'], $centres)) {
                $errors[] = $this->error('cc_code', "CC Code {$norm['cc_code']} was not found. Use a code from the Valid Codes sheet of the template.", $row['cells']);
            }
            if ($norm['kind'] === 'article' && $norm['code'] !== null && $articles !== null && !isset($articles[$norm['code']])) {
                $errors[] = $this->error('code', "Article Code {$norm['code']} does not exist in the article catalogue.", $row['cells']);
            }

            $rows[$i]['errors'] = $errors;

            if (!$errors) {
                $rows[$i]['data'] = $this->data($norm, $units[$norm['bu_code']] ?? null, $centres[$norm['cc_code']] ?? null, $articles[$norm['code']] ?? null, $year, $stamp);
                $rows[$i]['key'] = $this->key($norm['kind'], $norm['bu_code'], $norm['cc_code'], $norm['code'], $norm['budget']);
                $ready[] = $i;
            }
        }

        // 3. Duplicates: against saved records of the selected plan, and inside the file itself
        $saved = $this->savedRecords($ready, $rows, $year, $stamp);

        $first = $last = [];

        foreach ($ready as $i) {
            $key = $rows[$i]['key'];
            $first[$key] ??= $rows[$i]['n'];
            $last[$key] = $rows[$i]['n'];
        }

        // 4. Park the result
        $okHandle = $staging->open('ok.jsonl');
        $errorHandle = $staging->open('errors.jsonl');

        $meta = [
            'version' => 1,
            'user' => $userId,
            'file' => $fileName,
            'year' => $year,
            'budget_year' => $stamp['budget_year'] ?? null,
            'budget_version' => $stamp['budget_version'] ?? null,
            'checked_at' => now()->toDateTimeString(),
            'rows' => count($rows),
            'unchecked' => $unchecked,
            'ok' => 0,
            'bad' => 0,
            'dup_db' => 0,
            'dup_file' => 0,
            'budget_ok' => 0.0,
            'kinds' => [],
            'combos' => [],
            'problems' => [],
            'ready_preview' => [],
            'duplicate_preview' => [],
            'error_preview' => [],
        ];

        $headings = SubmissionTemplate::headings();
        foreach ($rows as $row) {
            if ($row['errors']) {
                $meta['bad']++;

                foreach (array_unique(array_column($row['errors'], 'c')) as $column) {
                    $meta['problems'][$column] = ($meta['problems'][$column] ?? 0) + 1;
                }

                Staging::put($errorHandle, [
                    'n' => $row['n'],
                    'raw' => array_map(fn($slug) => $row['cells'][$slug] ?? null, $headings),
                    'e' => $row['errors'],
                ]);

                if (count($meta['error_preview']) < self::PREVIEW_ERRORS) {
                    $meta['error_preview'][] = ['n' => $row['n'], 'e' => $row['errors']];
                }

                continue;
            }

            $key = $row['key'];
            $db = $saved[$key] ?? null;
            $rep = $first[$key] !== $row['n'];
            $sup = $last[$key] !== $row['n'];

            Staging::put($okHandle, ['n' => $row['n'], 'd' => $row['data'], 'db' => $db, 'rep' => $rep, 'sup' => $sup]);

            $meta['ok']++;
            $meta['kinds'][$row['norm']['kind']] = ($meta['kinds'][$row['norm']['kind']] ?? 0) + 1;
            $meta['budget_ok'] += (float)$row['data']['budget_amount'];
            $meta['dup_db'] += $db !== null ? 1 : 0;
            $meta['dup_file'] += $rep ? 1 : 0;

            $combo = 'c' . ($db !== null ? 1 : 0) . ($rep ? 1 : 0) . ($sup ? 1 : 0);
            $meta['combos'][$combo] = ($meta['combos'][$combo] ?? 0) + 1;

            $preview = [
                'n' => $row['n'],
                'kind' => $row['norm']['kind'],
                'description' => Str::limit((string)$row['data']['procurement_description'], 90),
                'code' => $row['norm']['code'],
                'bu' => $row['norm']['bu_code'],
                'cc' => $row['norm']['cc_code'],
                'budget' => (float)$row['data']['budget_amount'],
                'state' => $db !== null ? 'saved' : ($rep ? 'repeat' : 'new'),
                'db' => $db,
            ];

            if (count($meta['ready_preview']) < self::PREVIEW_READY) {
                $meta['ready_preview'][] = $preview;
            }
            if (($db !== null || $rep) && count($meta['duplicate_preview']) < self::PREVIEW_DUPLICATES) {
                $meta['duplicate_preview'][] = $preview;
            }
        }

        fclose($okHandle);
        fclose($errorHandle);

        arsort($meta['problems']);

        $staging->writeMeta($meta);

        return $meta;
    }

    /**
     * Looks the codes up in bulk. Returns null (and records the label in $unchecked) when the reference
     * data cannot be reached, so the caller skips that check instead of rejecting the whole file.
     *
     * @return array|null
     */
    private function lookup(string $label, array $codes, callable $fetch, array &$unchecked): ?array
    {
        if (!$codes) {
            return [];
        }

        try {
            return $fetch($this->keys($codes));
        } catch (Throwable $e) {
            report($e);
            \Illuminate\Support\Facades\Log::warning("Submission upload: {$label} lookup skipped, reference data unreachable: " . get_class($e) . ': ' . $e->getMessage());

            $unchecked[] = $label;

            return null;
        }
    }

    // ------------------------------------------------------------------ reading

    /**
     * Data rows of the first sheet, as [ 'n' => Excel row number, 'cells' => [heading slug => value] ].
     *
     * @throws UploadProblem
     */
    public function read(string $path): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);

            $names = $reader->listWorksheetNames($path);

            if (!$names) {
                throw new UploadProblem('The workbook has no sheets. Please use the downloaded template.');
            }

            $reader->setLoadSheetsOnly([$names[0]]);

            $spreadsheet = $reader->load($path);
            $grid = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        } catch (UploadProblem $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw new UploadProblem('The workbook could not be read. Please re-save it in Excel as .xlsx and upload again.');
        }

        $map = [];

        foreach (($grid[0] ?? []) as $index => $heading) {
            $slug = Str::slug(trim((string)$heading), '_');

            if ($slug !== '' && !isset($map[$slug])) {
                $map[$slug] = $index;
            }
        }

        $required = SubmissionTemplate::headings();
        $missing = array_values(array_diff($required, array_keys($map)));

        if ($missing) {
            $pretty = implode(', ', array_map(fn($h) => strtoupper(str_replace('_', ' ', $h)), $missing));

            throw new UploadProblem("The file is missing required column(s): {$pretty}. Please download the latest template and copy your data into it.");
        }

        $rows = [];

        for ($i = 1, $count = count($grid); $i < $count; $i++) {
            $cells = [];
            $blank = true;

            foreach ($required as $slug) {
                $value = $grid[$i][$map[$slug]] ?? null;
                $cells[$slug] = $value;

                if ($value !== null && trim((string)$value) !== '') {
                    $blank = false;
                }
            }

            $grid[$i] = null;

            if (!$blank) {
                $rows[] = ['n' => $i + 1, 'cells' => $cells];
            }
        }

        if (!$rows) {
            throw new UploadProblem('The file has the column headings but no data rows. Fill in your procurement items from row 2 downwards on the first sheet, then upload again.');
        }

        if (count($rows) > self::MAX_ROWS) {
            throw new UploadProblem('The file has ' . number_format(count($rows)) . ' rows. The most that can be uploaded at once is ' . number_format(self::MAX_ROWS) . '. Please split it into smaller files.');
        }

        return $rows;
    }

    // ------------------------------------------------------------------ checks

    /**
     * @return array{0: array, 1: array} normalised values, and the problems found
     */
    private function checkRow(array $cells): array
    {
        $errors = [];

        $description = $this->text($cells['procurement_description'] ?? null);
        if ($description === null) {
            $errors[] = $this->error('procurement_description', 'The Procurement Description is required.', $cells);
        } elseif (mb_strlen($this->sanitize($description)) > 900) {
            $errors[] = $this->error('procurement_description', 'The Procurement Description is too long (900 characters at most).', $cells);
        }

        $kind = $this->kindOf($cells['item_type'] ?? null, $errors, $cells);
        $codeLabel = $kind !== null ? self::TYPES[$kind][1] : 'Code';

        $code = $this->text($cells['code'] ?? null);
        if ($code === null) {
            $errors[] = $this->error('code', "The {$codeLabel} is required.", $cells);
        } elseif (mb_strlen($code) > 191) {
            $errors[] = $this->error('code', "The {$codeLabel} is too long (191 characters at most).", $cells);
        }

        $funds = $this->text($cells['source_of_funds'] ?? null);
        if ($funds === null) {
            $errors[] = $this->error('source_of_funds', 'The Source of Funds is required.', $cells);
        } elseif (mb_strlen($funds) > 191) {
            $errors[] = $this->error('source_of_funds', 'The Source of Funds is too long (191 characters at most).', $cells);
        }

        $quantity = $this->number($cells, 'quantity', 'Quantity', $errors, min: 0, whole: true);
        $unitCost = $this->number($cells, 'unit_cost', 'Unit Cost', $errors, min: 0);
        $budget = $this->number($cells, 'budget_amount', 'Budget Amount', $errors, min: $kind === 'article' ? 1 : null);

        $tender = $this->date($cells, 'tender_advertised_at', 'Tender Advertised Date', $errors);
        $execution = $this->date($cells, 'contract_execution_at', 'Contract Execution Date', $errors);
        $completion = $this->date($cells, 'contract_completion_at', 'Contract Completion Date', $errors);

        $duration = $this->number($cells, 'duration', 'Contract Duration', $errors, min: 0, whole: true);
        $bu = $this->number($cells, 'bu_code', 'BU Code', $errors, whole: true);
        $cc = $this->number($cells, 'cc_code', 'CC Code', $errors, whole: true);

        $department = $this->text($cells['user_department'] ?? null);
        if ($department !== null && mb_strlen($department) > 191) {
            $errors[] = $this->error('user_department', 'The User Department is too long (191 characters at most).', $cells);
        }

        return [[
            'kind' => $kind,
            'description' => $description,
            'code' => $code,
            'funds' => $funds,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'budget' => $budget,
            'tender' => $tender,
            'execution' => $execution,
            'completion' => $completion,
            'duration' => $duration,
            'bu_code' => $bu,
            'cc_code' => $cc,
            'department' => $department,
        ], $errors];
    }

    /**
     * The item type of a row: "Article", "Account" or "Project" (any case, singular or plural).
     * Records the problem and returns null when it is missing, unknown, or projects are not switched on yet.
     */
    private function kindOf(mixed $value, array &$errors, array $cells): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            $errors[] = $this->error('item_type', 'The Item Type is required. Choose Article, Account or Project.', $cells);

            return null;
        }

        $kind = rtrim(strtolower($text), 's');

        if (!isset(self::TYPES[$kind])) {
            $errors[] = $this->error('item_type', 'The Item Type must be Article, Account or Project.', $cells);

            return null;
        }

        if ($kind === 'project' && !EnsureProjectSubmissionsReady::isReady()) {
            $errors[] = $this->error('item_type', 'Project uploads are not switched on yet. The database needs a one-time update (php artisan migrate); please ask the system administrator.', $cells);

            return null;
        }

        return $kind;
    }

    /** A required number. Returns it as text so codes are not mangled, or null after recording the problem. */
    private function number(array $cells, string $slug, string $label, array &$errors, ?float $min = null, bool $whole = false): ?string
    {
        $raw = $this->text($cells[$slug] ?? null);

        if ($raw === null) {
            $errors[] = $this->error($slug, "The {$label} is required.", $cells);

            return null;
        }

        if (!is_numeric($raw)) {
            $errors[] = $this->error($slug, "The {$label} must be a number. Enter digits only, without commas or currency symbols.", $cells);

            return null;
        }

        $number = (float)$raw;

        if ($whole && floor($number) != $number) {
            $errors[] = $this->error($slug, "The {$label} must be a whole number.", $cells);

            return null;
        }

        if ($min !== null && $number < $min) {
            $errors[] = $this->error($slug, "The {$label} must be at least " . rtrim(rtrim(number_format($min, 2, '.', ''), '0'), '.') . '.', $cells);

            return null;
        }

        if (abs($number) >= 1e15) {
            $errors[] = $this->error($slug, "The {$label} is too large.", $cells);

            return null;
        }

        return $whole ? (string)(int)$number : $raw;
    }

    private function date(array $cells, string $slug, string $label, array &$errors): ?string
    {
        $raw = $cells[$slug] ?? null;

        if ($raw === null || trim((string)$raw) === '') {
            $errors[] = $this->error($slug, "The {$label} is required.", $cells);

            return null;
        }

        $parsed = $this->parseDate($raw);

        if ($parsed === null) {
            $year = now()->format('Y');
            $format = "Date must be in format DD/MM/YYYY or D Month YYYY (e.g. 01/01/{$year} or 1 January {$year}).";

            $errors[] = $this->error(
                $slug,
                $this->numberAsDate($cells, $slug, $label) ?? "The {$label} must be a date. {$format}",
                $cells
            );
        }

        return $parsed;
    }

    /**
     * A date cell that holds a plain number (e.g. 92829) is an Excel date serial that lands far outside
     * any sensible year. That nearly always means the cell is a formula that adds up other cells, so say so.
     */
    private function numberAsDate(array $cells, string $slug, string $label): ?string
    {
        $raw = $cells[$slug] ?? null;

        if (!(is_int($raw) || is_float($raw) || (is_string($raw) && is_numeric(trim($raw))))) {
            return null;
        }

        $serial = (float)$raw;
        $shown = rtrim(rtrim(number_format($serial, 2, '.', ''), '0'), '.');
        $when = ($serial >= 1 && $serial <= 2958465)
            ? 'which Excel reads as the year ' . ExcelDate::excelToDateTimeObject($serial)->format('Y')
            : 'which is not a date Excel can show';

        $message = "The {$label} is the number {$shown}, {$when}. A date is needed, entered as DD/MM/YYYY.";

        // The other two date columns, added together, give exactly this number
        $tender = $cells['tender_advertised_at'] ?? null;
        $execution = $cells['contract_execution_at'] ?? null;

        if ($slug === 'contract_completion_at'
            && is_numeric($tender) && is_numeric($execution)
            && abs(((float)$tender + (float)$execution) - $serial) < 0.5
        ) {
            $message .= ' This number is the Tender Advertised date and the Contract Execution date added together. '
                . 'Replace the formula in this column with the real completion date (for example the execution date plus the duration, shown as a date).';
        } else {
            $message .= ' If this cell contains a formula, replace it with the real date.';
        }

        return $message;
    }

    /** Excel serial numbers and the written formats, nothing else, and only sensible years. */
    public function parseDate(mixed $raw): ?string
    {
        $value = is_string($raw) ? trim($raw) : $raw;

        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            $serial = (float)$value;

            if ($serial < 1 || $serial > 2958465) {
                return null;
            }

            $date = ExcelDate::excelToDateTimeObject($serial);
        } elseif (is_string($value) && $value !== '') {
            $date = null;

            foreach (self::DATE_FORMATS as $format) {
                $candidate = DateTime::createFromFormat('!' . $format, $value);
                $problems = DateTime::getLastErrors();

                // PHP 8.2+ returns false when there was nothing to report
                if ($candidate !== false && ($problems === false || ($problems['warning_count'] === 0 && $problems['error_count'] === 0))) {
                    $date = $candidate;
                    break;
                }
            }

            if ($date === null) {
                return null;
            }
        } else {
            return null;
        }

        $year = (int)$date->format('Y');

        return ($year >= 1990 && $year <= 2100) ? $date->format('Y-m-d') : null;
    }

    // ------------------------------------------------------------------ building the record

    private function data(array $norm, ?string $buName, ?string $ccName, ?array $article, string $year, array $stamp = []): array
    {
        $data = [
            'annual_tag' => $year,
            'version' => $this->versionOf($stamp),
        ] + $stamp + [
            'procurement_description' => $this->sanitize($norm['description']),
        ];

        if ($norm['kind'] === 'article') {
            $data += [
                'article_code' => trim((string)($article['code_article'] ?? $norm['code'])),
                'article_description' => $this->sanitize(strtoupper((string)($article['description'] ?? ($article === null ? $norm['description'] : '')))) ?: null,
                'code_group' => $this->text($article['code_group'] ?? null),
                'code_group_description' => $this->sanitize($this->text($article['code_group_description'] ?? null)),
                'code_subgroup' => $this->text($article['code_subgroup'] ?? null),
                'code_sub_group_description' => $this->sanitize($this->text($article['code_sub_group_description'] ?? null)),
                'code_class' => $this->text($article['code_class'] ?? null),
                'code_class_description' => $this->sanitize($this->text($article['code_class_description'] ?? null)),
                'price_map' => is_numeric($article['price_map'] ?? null) ? $article['price_map'] : 0,
                'unit_of_measure' => $this->text($article['unit_of_measure'] ?? null),
            ];
        } else {
            $data += [
                self::TYPES[$norm['kind']][0] => $norm['code'],
                'price_map' => 0,
                'unit_of_measure' => 0,
            ];
        }

        return $data + [
                'funding_source' => $norm['funds'],
                'quantity' => (int)$norm['quantity'],
                'unit_cost' => (float)$norm['unit_cost'],
                'budget_amount' => number_format((float)$norm['budget'], 2, '.', ''),
                'tender_advertised_at' => $norm['tender'],
                'contract_execution_at' => $norm['execution'],
                'contract_duration' => (int)$norm['duration'],
                'contract_completion_at' => $norm['completion'],
                'bu_code' => $norm['bu_code'],
                'bu_name' => $buName,
                'cc_code' => $norm['cc_code'],
                'cc_name' => $ccName,
                'directorate' => Directorates::forUnit($norm['bu_code'], $norm['cc_code']),
                'user_department' => $this->sanitize($norm['department']),
            ];
    }

    /** The version number saved on the row: that of the selected plan, or 1 when the plan has no numeric version. */
    private function versionOf(array $stamp): int
    {
        $version = trim((string)($stamp['budget_version'] ?? ''));

        return ctype_digit($version) && (int)$version > 0 ? (int)$version : 1;
    }

    /** Same cleaning the old import applied to free text. */
    public function sanitize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return str_replace(
            ["'", "`", "/", "\\", '"'],
            ["`", "", "", "", "``", ""],
            strtoupper(trim($value))
        );
    }

    // ------------------------------------------------------------------ duplicates

    /** @return array<string, int> duplicate key => id of the newest saved record with it */
    private function savedRecords(array $ready, array $rows, string $year, array $stamp = []): array
    {
        if (!$ready) {
            return [];
        }

        $byKind = [];
        foreach ($ready as $i) {
            $byKind[$rows[$i]['norm']['kind']][$rows[$i]['norm']['code']] = true;
        }

        $saved = [];

        foreach ($byKind as $kind => $codes) {
            try {
                $existing = $this->lookups->existing(self::TYPES[$kind][0], $year, $this->keys($codes), $stamp);
            } catch (Throwable $e) {
                report($e);

                throw new UploadProblem('Existing records could not be checked for duplicates right now. Nothing was saved. Please try again in a few minutes.');
            }

            foreach ($existing as $record) {
                $key = $this->key($kind, $record['bu_code'], $record['cc_code'], $record['code'], $record['budget']);

                if (!isset($saved[$key]) || $record['id'] > $saved[$key]) {
                    $saved[$key] = $record['id'];
                }
            }
        }

        return $saved;
    }

    private function key(string $kind, mixed $bu, mixed $cc, mixed $code, mixed $budget): string
    {
        return implode('|', [$kind, trim((string)$bu), trim((string)$cc), trim((string)$code), number_format((float)$budget, 2, '.', '')]);
    }

    // ------------------------------------------------------------------ small helpers

    /** Cell value as clean text: no padding, whole floats without ".0", empty as null. */
    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) == $value && abs($value) < 1e15) {
            $value = (int)$value;
        }

        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

    /** @return string[] array keys back as strings (PHP turns numeric keys into ints) */
    private function keys(array $set): array
    {
        return array_map('strval', array_keys($set));
    }

    private function error(string $slug, string $message, array $cells): array
    {
        $value = $cells[$slug] ?? null;
        $value = is_scalar($value) ? (string)$value : '';

        return [
            'c' => strtoupper(str_replace('_', ' ', $slug)),
            'm' => $message,
            'v' => mb_substr($value, 0, 80),
        ];
    }
}
