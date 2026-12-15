<?php

namespace App\Support;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Support\Xlsx\QueryExport;
use App\Support\Xlsx\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Excel file of an article, account, project or combined submissions list.
 *
 * Only the exported columns are read, in the order the page shows (the chosen "sort by" included),
 * and the rows are written straight to disk (see QueryExport). A list page does not build the file
 * itself: it parks the filters with stash() and sends the browser to the download address, so a long
 * export is a normal file download and not a huge response to the page.
 */
class SubmissionExporter
{
    private const FILE_PREFIX = [
        'article' => 'submission-articles',
        'account' => 'submission-accounts',
        'project' => 'submission-projects',
        'all' => 'submissions-all',
    ];

    public function __construct(private string $kind)
    {
        if (!in_array($kind, SubmissionList::KINDS, true)) {
            throw new \InvalidArgumentException("Unknown submission list [$kind].");
        }
    }

    /** @var array<string, string>|null tag of each plan, keyed "year|version" */
    private ?array $planTags = null;

    /** Park the filters of a list for the download address. Returns the token to put in it. */
    public static function stash(string $kind, array $filters, ?string $filePrefix = null): string
    {
        return ExportTicket::issue([
            'kind' => $kind,
            'filters' => $filters,
            'prefix' => $filePrefix,
        ]);
    }

    /**
     * Build the file for a parked request.
     *
     * @return array{0: string, 1: string} path of the file, name to download it as
     */
    public static function run(array $payload): array
    {
        $exporter = new self((string)$payload['kind']);
        $filters = $payload['filters'] ?? [];

        $path = $exporter->write(SubmissionList::query($exporter->kind, $filters), (string)($filters['sort'] ?? ''));

        return [$path, $exporter->fileName($payload['prefix'] ?? null)];
    }

    public function fileName(?string $prefix = null): string
    {
        return ($prefix ?: self::FILE_PREFIX[$this->kind]) . '-' . now()->format('Ymd-His') . '.xlsx';
    }

    /**
     * Write every row of the query to a new .xlsx and return its path. The caller deletes the file.
     */
    public function write(Builder $query, string $sort = ''): string
    {
        $columns = $this->columns();

        $select = array_values(array_unique(array_merge(
            ['id'],
            ...array_map(fn (array $column) => in_array($column[1], ['__type', '__code'], true)
                ? ['article_code', 'account_code', 'project_code']
                : [$column[1]], $columns)
        )));

        if (!EnsureProjectSubmissionsReady::isReady()) {
            $select = array_values(array_diff($select, ['project_code']));
        }

        $base = $query->toBase()->reorder()->select($select);
        SubmissionList::ordered($base, $this->kind, $sort);

        return QueryExport::write(
            $base,
            array_map(fn (array $column) => [$column[0], $this->writerType($column[2]), $column[3]], $columns),
            'Submissions',
            fn ($row) => $this->values($row, $columns)
        );
    }

    /**
     * heading, column, type (text, date, number, money), width.
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: int}>
     */
    public function columns(): array
    {
        $columns = match ($this->kind) {
            'account' => [['Account code', 'account_code', 'text', 16]],
            'project' => [['Project code', 'project_code', 'text', 16]],
            // One Code column holds the article, account or project code; Type says which it is.
            'all' => [['Type', '__type', 'text', 10], ['Code', '__code', 'text', 16], ['Article description', 'article_description', 'text', 40]],
            default => [['Article code', 'article_code', 'text', 16], ['Article description', 'article_description', 'text', 40]],
        };

        $columns = array_merge($columns, [
            ['Procurement description', 'procurement_description', 'text', 50],
            ['Business unit code', 'bu_code', 'text', 14],
            ['Business unit name', 'bu_name', 'text', 28],
            ['Cost unit code', 'cc_code', 'text', 14],
            ['Cost unit name', 'cc_name', 'text', 28],
            ['Budget amount (ZMW)', 'budget_amount', 'money', 18],
            ['Quantity', 'quantity', 'number', 12],
            ['Unit cost (ZMW)', 'unit_cost', 'money', 16],
        ]);

        if (BudgetStamp::ready()) {
            $columns[] = ['Budget year', 'budget_year', 'text', 12];
            $columns[] = ['Budget version', 'budget_version', 'text', 14];
        }

        $columns = array_merge($columns, [
            ['Annual tag', 'annual_tag', 'text', 11],
            ['Version', 'version', 'text', 9],
        ]);

        if (in_array($this->kind, ['article', 'all'], true)) {
            $columns = array_merge($columns, [
                ['Group code', 'code_group', 'text', 11],
                ['Group description', 'code_group_description', 'text', 28],
                ['Subgroup code', 'code_subgroup', 'text', 13],
                ['Subgroup description', 'code_sub_group_description', 'text', 28],
                ['Class code', 'code_class', 'text', 11],
                ['Class description', 'code_class_description', 'text', 28],
            ]);
        }

        return array_merge($columns, [
            ['Tender advertised', 'tender_advertised_at', 'date', 17],
            ['Contract execution', 'contract_execution_at', 'date', 18],
            ['Contract completion', 'contract_completion_at', 'date', 19],
            ['Contract duration', 'contract_duration', 'text', 17],
            ['Uploaded by (staff no.)', 'created_by_man_no', 'text', 20],
            ['Uploaded by (name)', 'created_by_name', 'text', 26],
            ['Uploader business unit', 'created_by_bu_name', 'text', 28],
            ['Uploader directorate', 'created_by_directorate', 'text', 24],
            ['Uploaded at', 'created_at', 'text', 20],
        ]);
    }

    private function writerType(string $type): string
    {
        return match ($type) {
            'money' => XlsxWriter::MONEY,
            'number' => XlsxWriter::NUMBER,
            default => XlsxWriter::TEXT,
        };
    }

    /** @param object $row */
    private function values($row, array $columns): array
    {
        $values = [];

        foreach ($columns as [, $column, $type]) {
            if ($column === '__type') {
                $values[] = $this->rowType($row);

                continue;
            }

            if ($column === '__code') {
                $values[] = $this->rowCode($row);

                continue;
            }

            $value = $row->{$column} ?? null;

            if ($column === 'annual_tag') {
                $value = $this->annualTagOf($row, $value);
            }

            if ($type === 'date') {
                $value = QueryExport::plainDate($value);
            } elseif ($value !== null && !is_scalar($value)) {
                $value = (string)$value;
            }

            $values[] = $value;
        }

        return $values;
    }

    /**
     * The annual tag of the plan a row was submitted under, so a download shows the tag set on the
     * plan. A plan without a tag uses its year (as when saving); rows with no plan keep the tag
     * they were saved with (the calendar year they were uploaded in).
     *
     * @param object $row
     */
    private function annualTagOf($row, mixed $saved): mixed
    {
        $year = trim((string)($row->budget_year ?? ''));

        if ($year === '') {
            return $saved;
        }

        $this->planTags ??= BudgetStamp::planTags();

        return $this->planTags[$year . '|' . trim((string)($row->budget_version ?? ''))] ?? $year;
    }

    /** The article, account or project code of a row, whichever it has. @param object $row */
    private function rowCode($row): string
    {
        foreach (['article_code', 'account_code', 'project_code'] as $column) {
            if (filled($row->{$column} ?? null)) {
                return (string)$row->{$column};
            }
        }

        return '';
    }

    /** @param object $row */
    private function rowType($row): string
    {
        if (filled($row->article_code ?? null)) {
            return 'Article';
        }

        return filled($row->account_code ?? null) ? 'Account' : 'Project';
    }
}
