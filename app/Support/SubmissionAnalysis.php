<?php

namespace App\Support;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Models\Submission;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Looks for the submitted items that deserve a second look: unusual unit costs and amounts, rows
 * whose arithmetic does not add up, duplicates, missing or contradictory data, and business units
 * that stand out. Nothing here is a verdict: every finding says why it was flagged and how far it is
 * from what is normal, so a person can decide.
 *
 * The method is deliberately plain and explainable:
 *  - Outliers use the median and the median absolute deviation (MAD), which a few extreme rows cannot
 *    drag around the way a mean and a standard deviation can. A "robust z-score" of 3.5 or more is the
 *    usual cut-off. Amounts are compared on a log scale, because budgets are skewed.
 *  - Items are only compared with their own kind: the same article and unit of measure for unit
 *    costs; the same group (articles) or the same section (accounts, projects) for amounts.
 *  - A first-digit (Benford) test of all amounts is reported as a pointer, not as proof.
 *
 * The statistics are computed inside the database (analytic functions), so only the rows that were
 * flagged, and a few small summaries, travel to the application. The result is cached per plan.
 */
class SubmissionAnalysis
{
    /** key => [title, icon, what it looks for] */
    public const CHECKS = [
        'price' => ['Unit-cost outliers', 'fa-tags', 'Unit cost far from what other rows of the same article (and unit of measure) cost.'],
        'amount' => ['Unusually large amounts', 'fa-coins', 'Budget far above the typical amount of its group (articles) or section (accounts, projects).'],
        'math' => ['Calculation mismatches', 'fa-calculator', 'Quantity multiplied by unit cost does not equal the budget amount.'],
        'duplicates' => ['Possible duplicates', 'fa-clone', 'Identical rows: same code, business and cost unit, quantity, amount and description.'],
        'quality' => ['Data quality', 'fa-clipboard-check', 'Missing amounts or descriptions, and dates that contradict each other.'],
    ];

    public const SEVERITIES = ['high' => 3, 'medium' => 2, 'low' => 1];

    /** Findings kept per check (the true count is always reported). */
    private const CAP = 5000;

    private const CACHE_MINUTES = 10;

    private const MIN_PRICE_PEERS = 5;

    private const MIN_AMOUNT_PEERS = 8;

    private const MIN_UNIT_PEERS = 8;

    private const ZMW = "(currency IS NULL OR UPPER(TRIM(currency)) = 'ZMW')";

    /**
     * @param string $plan "year|version"; empty analyses all plans
     * @param string $directorate only the submissions of this directorate; empty means all
     */
    public function __construct(private readonly string $plan = '', private readonly string $directorate = '')
    {
    }

    /** The analysis of the plan, from the cache when nothing has been submitted since. */
    public function report(bool $fresh = false): array
    {
        $key = 'submission-analysis:v2:' . md5($this->plan . '#' . trim($this->directorate)) . ':' . $this->fingerprint();

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->analyse());
    }

    /** Changes whenever rows are added, edited or deleted, so a cached report is never stale. */
    private function fingerprint(): string
    {
        try {
            $query = Submission::query()->toBase();
            [$where, $bindings] = $this->planConditions();

            if ($where !== '') {
                $query->whereRaw($where, $bindings);
            }

            $row = $query->selectRaw('COUNT(*) AS c, MAX(created_at) AS m, MAX(updated_at) AS u, SUM(budget_amount) AS b')->first();

            return md5(json_encode([$row->c ?? 0, $row->m ?? '', $row->u ?? '', $row->b ?? 0]));
        } catch (Throwable) {
            return (string)now()->format('YmdHi');
        }
    }

    /** @return array{0: string, 1: array<int, string>} SQL (without WHERE) limiting rows to the plan, and its bindings */
    private function planConditions(): array
    {
        [$year, $version] = array_pad(explode('|', trim($this->plan), 2), 2, '');
        $year = trim($year);
        $version = trim($version);
        $conditions = [];
        $bindings = [];

        if ($year !== '') {
            $conditions[] = BudgetStamp::yearExpression() . ' = ?';
            $bindings[] = $year;
        }

        if ($version !== '') {
            $conditions[] = BudgetStamp::versionExpression() . ' = ?';
            $bindings[] = $version;
        }

        if (trim($this->directorate) !== '') {
            $conditions[] = 'directorate = ?';
            $bindings[] = trim($this->directorate);
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    /**
     * The rows of the plan, one line per submission, with the columns every check needs.
     *
     * @return array{0: string, 1: array<int, string>} a SELECT (to be used as a sub query) and its bindings
     */
    private function source(): array
    {
        $columns = [
            'id', 'article_code', 'account_code', 'article_description', 'procurement_description',
            'bu_code', 'bu_name', 'cc_code', 'directorate', 'quantity', 'unit_cost', 'budget_amount',
            'unit_of_measure', 'currency', 'code_group', 'code_group_description',
            'tender_advertised_at', 'contract_execution_at', 'contract_completion_at',
            'created_by_man_no', 'created_by_name', 'created_at',
        ];

        if (EnsureProjectSubmissionsReady::isReady()) {
            $columns[] = 'project_code';
        }

        [$where, $bindings] = $this->planConditions();
        $year = BudgetStamp::yearExpression();

        $sql = 'SELECT ' . implode(', ', $columns)
            . ', ' . $year . ' AS plan_year'
            . ", CASE WHEN REGEXP_LIKE({$year}, '^[0-9]{4}\$') THEN TO_NUMBER({$year}) END AS py"
            . ' FROM submissions WHERE deleted_at IS NULL' . ($where !== '' ? ' AND ' . $where : '');

        return [$sql, $bindings];
    }

    /** @return array<int, object> */
    private function select(string $sql, array $bindings): array
    {
        return (new Submission())->getConnection()->select($sql, $bindings);
    }

    /**
     * Rows that are far from the rest of their peer group, by the robust z-score.
     *
     * @param string $value SQL of the number compared (in the source's columns)
     * @param string $group SQL that makes the peer group of a row
     * @param string $filter SQL limiting the rows that are compared at all
     * @param string $condition SQL on val, med, mad, peers: what makes a row an outlier
     * @return array<int, object>
     */
    private function outliers(string $value, string $group, string $filter, string $condition, int $minimumPeers): array
    {
        [$source, $bindings] = $this->source();

        $sql = "SELECT * FROM (
                    SELECT d.*, MEDIAN(dev) OVER (PARTITION BY grp) AS mad FROM (
                        SELECT p.*, ABS(val - med) AS dev FROM (
                            SELECT s.*, {$value} AS val, {$group} AS grp,
                                   MEDIAN({$value}) OVER (PARTITION BY {$group}) AS med,
                                   COUNT(*) OVER (PARTITION BY {$group}) AS peers
                            FROM ({$source}) s
                            WHERE {$filter}
                        ) p
                    ) d
                ) x
                WHERE peers >= {$minimumPeers} AND ({$condition})";

        return $this->select($sql, $bindings);
    }

    private function analyse(): array
    {
        $found = array_fill_keys(array_keys(self::CHECKS), []);
        $projects = EnsureProjectSubmissionsReady::isReady();

        // ---- the five checks: only flagged rows come back ------------------------------------
        $uom = "NVL(UPPER(TRIM(unit_of_measure)), '-')";

        foreach ($this->outliers(
            'unit_cost',
            "article_code || '|' || {$uom}",
            'article_code IS NOT NULL AND unit_cost > 0 AND ' . self::ZMW,
            'med > 0 AND ((mad > 0 AND ABS(0.6745 * (val - med) / NULLIF(mad, 0)) >= 3.5 AND GREATEST(val / NULLIF(med, 0), med / val) >= 2)'
                . ' OR (mad = 0 AND GREATEST(val / NULLIF(med, 0), med / val) >= 3))',
            self::MIN_PRICE_PEERS
        ) as $record) {
            $row = $this->rowOf($record);

            if ($finding = $this->priceFinding($row, $record)) {
                $found['price'][] = [$row, $finding];
            }
        }

        $key = "CASE WHEN article_code IS NOT NULL THEN 'article|' || code_group WHEN account_code IS NOT NULL THEN 'account' ELSE 'project' END";

        foreach ($this->outliers(
            'LOG(10, budget_amount)',
            $key,
            'budget_amount > 0 AND ' . self::ZMW,
            '(mad > 0 AND 0.6745 * (val - med) / NULLIF(mad, 0) >= 3.5 AND POWER(10, val - med) >= 5) OR (mad = 0 AND POWER(10, val - med) >= 10)',
            self::MIN_AMOUNT_PEERS
        ) as $record) {
            $row = $this->rowOf($record);

            if ($finding = $this->amountFinding($row, $record)) {
                $found['amount'][] = [$row, $finding];
            }
        }

        [$source, $bindings] = $this->source();

        $mismatches = $this->select(
            "SELECT s.* FROM ({$source}) s
             WHERE quantity > 0 AND unit_cost > 0 AND budget_amount > 0 AND " . self::ZMW . '
               AND ABS(quantity * unit_cost - budget_amount) > GREATEST(1, 0.01 * GREATEST(quantity * unit_cost, budget_amount))',
            $bindings
        );

        foreach ($mismatches as $record) {
            $row = $this->rowOf($record);

            if ($finding = $this->mathFinding($row)) {
                $found['math'][] = [$row, $finding];
            }
        }

        $partition = 'article_code, account_code, ' . ($projects ? 'project_code, ' : '')
            . 'bu_code, cc_code, quantity, ROUND(budget_amount, 2), LOWER(procurement_description), plan_year';

        $duplicates = $this->select(
            "SELECT * FROM (
                SELECT s.*, COUNT(*) OVER (PARTITION BY {$partition}) AS copies,
                       ROW_NUMBER() OVER (PARTITION BY {$partition} ORDER BY id) AS copy_no
                FROM ({$source}) s
                WHERE article_code IS NOT NULL OR account_code IS NOT NULL" . ($projects ? ' OR project_code IS NOT NULL' : '') . '
             ) x WHERE copies > 1',
            $bindings
        );

        foreach ($duplicates as $record) {
            $row = $this->rowOf($record);
            $copies = (int)$record->copies;

            $found['duplicates'][] = [$row, [
                $copies >= 3 ? 'high' : 'medium',
                (float)$copies,
                'Copy ' . (int)$record->copy_no . ' of ' . $copies . ' identical rows (same code, units, quantity, amount and description).',
                $copies . ' identical rows',
            ]];
        }

        $quality = $this->select(
            "SELECT s.* FROM ({$source}) s
             WHERE budget_amount IS NULL OR budget_amount <= 0 OR quantity IS NULL OR quantity <= 0
                OR (article_code IS NOT NULL AND (unit_cost IS NULL OR unit_cost <= 0))
                OR bu_code IS NULL OR cc_code IS NULL OR procurement_description IS NULL
                OR (tender_advertised_at IS NOT NULL AND contract_execution_at IS NOT NULL AND contract_execution_at < tender_advertised_at)
                OR (contract_execution_at IS NOT NULL AND contract_completion_at IS NOT NULL AND contract_completion_at < contract_execution_at)
                OR (py IS NOT NULL AND (
                       EXTRACT(YEAR FROM tender_advertised_at) NOT BETWEEN py - 2 AND py + 10
                    OR EXTRACT(YEAR FROM contract_execution_at) NOT BETWEEN py - 2 AND py + 10
                    OR EXTRACT(YEAR FROM contract_completion_at) NOT BETWEEN py - 2 AND py + 10))",
            $bindings
        );

        foreach ($quality as $record) {
            $row = $this->rowOf($record);

            if ($finding = $this->qualityFinding($row)) {
                $found['quality'][] = [$row, $finding];
            }
        }

        // ---- tallies over every row of the plan (small result sets) --------------------------
        $directorateRows = [];
        $rows = 0;
        $budget = 0.0;

        foreach ($this->select("SELECT NVL(directorate, 'Not specified') AS name, COUNT(*) AS n, SUM(budget_amount) AS b FROM ({$source}) GROUP BY NVL(directorate, 'Not specified')", $bindings) as $record) {
            $directorateRows[$record->name] = (int)$record->n;
            $rows += (int)$record->n;
            $budget += (float)$record->b;
        }

        $uploaderRows = [];

        foreach ($this->select("SELECT created_by_man_no AS man_no, COUNT(*) AS n FROM ({$source}) WHERE created_by_man_no IS NOT NULL GROUP BY created_by_man_no", $bindings) as $record) {
            $uploaderRows[trim((string)$record->man_no)] = (int)$record->n;
        }

        $digits = array_fill(1, 9, 0);

        foreach ($this->select(
            'SELECT TRUNC(budget_amount / POWER(10, TRUNC(LOG(10, budget_amount)))) AS digit, COUNT(*) AS n
               FROM (' . $source . ') WHERE budget_amount >= 1 AND ' . self::ZMW . '
              GROUP BY TRUNC(budget_amount / POWER(10, TRUNC(LOG(10, budget_amount))))',
            $bindings
        ) as $record) {
            $digit = (int)$record->digit;
            $digit = $digit >= 10 ? 1 : $digit; // floating point: 1000 can come out as 10 x 100

            if ($digit >= 1) {
                $digits[$digit] += (int)$record->n;
            }
        }

        $units = [];

        foreach ($this->select(
            "SELECT bu_code, MAX(bu_name) AS bu_name, MAX(directorate) AS directorate, COUNT(*) AS items,
                    SUM(budget_amount) AS budget, MAX(budget_amount) AS top
               FROM ({$source}) WHERE bu_code IS NOT NULL GROUP BY bu_code",
            $bindings
        ) as $record) {
            $units[] = [
                'code' => trim((string)$record->bu_code),
                'name' => trim((string)$record->bu_name),
                'directorate' => trim((string)$record->directorate),
                'items' => (int)$record->items,
                'budget' => (float)$record->budget,
                'top' => (float)$record->top,
            ];
        }

        return $this->assemble($found, $rows, $budget, $directorateRows, $uploaderRows, $digits, $units);
    }

    /**
     * @param array<string, array<int, array{0: array, 1: array}>> $found row and finding, by check
     */
    private function assemble(array $found, int $rows, float $budget, array $directorateRows, array $uploaderRows, array $digits, array $units): array
    {
        $checks = [];
        $top = [];
        $flaggedIds = [];
        $flaggedBudget = 0.0;
        $flaggedDirectorate = [];
        $flaggedUploader = [];
        $uploaderNames = [];
        $weight = self::SEVERITIES;

        $order = fn (array $a, array $b) => ($weight[$b['severity']] <=> $weight[$a['severity']])
            ?: ($b['score'] <=> $a['score'])
            ?: (($b['budget'] ?? 0) <=> ($a['budget'] ?? 0));

        foreach ($found as $check => $pairs) {
            $items = [];
            $count = ['count' => 0, 'high' => 0, 'budget' => 0.0];

            foreach ($pairs as [$row, [$severity, $score, $reason, $reference]]) {
                $count['count']++;
                $count['budget'] += $row['budget'] ?? 0;

                if ($severity === 'high') {
                    $count['high']++;
                }

                $items[] = [
                    'id' => $row['id'],
                    'check' => $check,
                    'kind' => $row['kind'],
                    'code' => $row['code'],
                    'description' => $row['description'],
                    'bu' => $row['bu'],
                    'bu_name' => $row['bu_name'],
                    'directorate' => $row['directorate'],
                    'qty' => $row['qty'],
                    'cost' => $row['cost'],
                    'budget' => $row['budget'],
                    'reference' => $reference,
                    'score' => round($score, 2),
                    'severity' => $severity,
                    'reason' => $reason,
                    'by' => $row['by'],
                    'by_name' => $row['by_name'],
                    'at' => $row['at'],
                ];

                if (!isset($flaggedIds[$row['id']])) {
                    $flaggedIds[$row['id']] = true;
                    $flaggedBudget += $row['budget'] ?? 0;

                    $directorate = $row['directorate'] ?: 'Not specified';
                    $flaggedDirectorate[$directorate] = ($flaggedDirectorate[$directorate] ?? 0) + 1;

                    if ($row['by'] !== '') {
                        $flaggedUploader[$row['by']] = ($flaggedUploader[$row['by']] ?? 0) + 1;
                        $uploaderNames[$row['by']] ??= $row['by_name'];
                    }
                }
            }

            usort($items, $order);
            $top = array_merge($top, array_slice($items, 0, 25));
            $checks[$check] = $count + ['truncated' => count($items) > self::CAP, 'items' => array_slice($items, 0, self::CAP)];
        }

        usort($top, fn (array $a, array $b) => ($weight[$b['severity']] <=> $weight[$a['severity']]) ?: (($b['budget'] ?? 0) <=> ($a['budget'] ?? 0)));

        $directorates = [];

        foreach ($directorateRows as $name => $total) {
            $flagged = $flaggedDirectorate[$name] ?? 0;
            $directorates[] = ['name' => $name, 'rows' => $total, 'flagged' => $flagged, 'rate' => $total > 0 ? round($flagged / $total * 100, 1) : 0.0];
        }

        usort($directorates, fn (array $a, array $b) => $b['flagged'] <=> $a['flagged']);

        $uploaders = [];

        foreach ($flaggedUploader as $manNo => $flagged) {
            $total = $uploaderRows[$manNo] ?? $flagged;
            $uploaders[] = ['man_no' => $manNo, 'name' => $uploaderNames[$manNo] ?? '', 'rows' => $total, 'flagged' => $flagged, 'rate' => round($flagged / max(1, $total) * 100, 1)];
        }

        usort($uploaders, fn (array $a, array $b) => $b['flagged'] <=> $a['flagged']);

        return [
            'plan' => $this->plan,
            'generated_at' => now()->format('d M Y H:i'),
            'summary' => [
                'rows' => $rows,
                'budget' => $budget,
                'flagged' => count($flaggedIds),
                'flaggedBudget' => $flaggedBudget,
                'high' => array_sum(array_column($checks, 'high')),
            ],
            'checks' => $checks,
            'top' => array_slice($top, 0, 12),
            'units' => $this->unitFindings($units, $budget),
            'benford' => $this->benford($digits),
            'directorates' => array_slice($directorates, 0, 20),
            'uploaders' => array_slice($uploaders, 0, 10),
        ];
    }

    /** A database row as the plain array the checks work on. */
    private function rowOf(object $row): array
    {
        $projects = EnsureProjectSubmissionsReady::isReady();
        $kind = filled($row->article_code) ? 'article' : (filled($row->account_code) ? 'account' : ($projects && filled($row->project_code ?? null) ? 'project' : 'other'));
        $currency = strtoupper(trim((string)($row->currency ?? '')));

        return [
            'id' => (int)$row->id,
            'kind' => $kind,
            'code' => trim((string)($row->{$kind . '_code'} ?? '')),
            'description' => trim((string)($kind === 'article' && filled($row->article_description) ? $row->article_description : $row->procurement_description)),
            'procurement' => trim((string)$row->procurement_description),
            'bu' => trim((string)$row->bu_code),
            'bu_name' => trim((string)$row->bu_name),
            'cc' => trim((string)$row->cc_code),
            'directorate' => trim((string)$row->directorate),
            'qty' => is_numeric($row->quantity) ? (float)$row->quantity : null,
            'cost' => is_numeric($row->unit_cost) ? (float)$row->unit_cost : null,
            'budget' => is_numeric($row->budget_amount) ? (float)$row->budget_amount : null,
            'zmw' => $currency === '' || $currency === 'ZMW',
            'group' => trim((string)$row->code_group),
            'group_name' => trim((string)$row->code_group_description),
            'advertised' => $this->time($row->tender_advertised_at),
            'execution' => $this->time($row->contract_execution_at),
            'completion' => $this->time($row->contract_completion_at),
            'plan_year' => (int)$row->plan_year,
            'by' => trim((string)$row->created_by_man_no),
            'by_name' => trim((string)$row->created_by_name),
            'at' => substr((string)$row->created_at, 0, 16),
        ];
    }

    private function time(mixed $value): ?int
    {
        if (blank($value)) {
            return null;
        }

        $time = strtotime((string)$value);

        return $time === false ? null : $time;
    }

    // ---------------------------------------------------------------------------------- checks

    /** @return array{0: string, 1: float, 2: string, 3: string}|null severity, score, reason, reference */
    private function priceFinding(array $row, object $stats): ?array
    {
        $median = (float)$stats->med;

        if ($median <= 0 || ($row['cost'] ?? 0) <= 0) {
            return null;
        }

        $ratio = $row['cost'] / $median;
        $factor = max($ratio, 1 / $ratio);
        $severity = $factor >= 10 ? 'high' : ($factor >= 3 ? 'medium' : 'low');

        return [
            $severity,
            $factor,
            sprintf('Unit cost ZMW %s is %s times %s than the typical ZMW %s of the %d rows of this article.', number_format($row['cost'], 2), $this->times($factor), $ratio >= 1 ? 'higher' : 'lower', number_format($median, 2), (int)$stats->peers),
            'Typical unit cost ZMW ' . number_format($median, 2),
        ];
    }

    private function amountFinding(array $row, object $stats): ?array
    {
        if (($row['budget'] ?? 0) <= 0) {
            return null;
        }

        $typical = 10 ** (float)$stats->med;
        $ratio = $row['budget'] / $typical;
        $mad = (float)$stats->mad;
        $z = $mad > 0 ? 0.6745 * ((float)$stats->val - (float)$stats->med) / $mad : null;

        $severity = ($ratio >= 100 || ($z ?? 0) >= 7) ? 'high' : (($z ?? 0) >= 5 ? 'medium' : 'low');
        $where = $row['kind'] === 'article' ? ($row['group_name'] !== '' ? 'group ' . $row['group_name'] : 'its group') : ($row['kind'] === 'account' ? 'accounts' : 'projects');

        return [
            $severity,
            $ratio,
            sprintf('Amount ZMW %s is %s times the typical ZMW %s of %s (%d rows).', number_format($row['budget'], 2), $this->times($ratio), number_format($typical, 2), $where, (int)$stats->peers),
            'Typical amount ZMW ' . number_format($typical, 2),
        ];
    }

    private function mathFinding(array $row): ?array
    {
        if (!$row['zmw'] || ($row['qty'] ?? 0) <= 0 || ($row['cost'] ?? 0) <= 0 || ($row['budget'] ?? 0) <= 0) {
            return null;
        }

        $expected = $row['qty'] * $row['cost'];
        $difference = abs($expected - $row['budget']);

        if ($difference <= max(1.0, 0.01 * max($expected, $row['budget']))) {
            return null;
        }

        $relative = $difference / max($expected, $row['budget']);
        $severity = $relative >= 0.5 ? 'high' : ($relative >= 0.1 ? 'medium' : 'low');

        return [
            $severity,
            $relative * 100,
            sprintf('Quantity %s x unit cost ZMW %s = ZMW %s, but the budget is ZMW %s (difference ZMW %s, %s%%).',
                $this->number($row['qty']), number_format($row['cost'], 2), number_format($expected, 2),
                number_format($row['budget'], 2), number_format($difference, 2), number_format($relative * 100, 1)),
            'Quantity x unit cost = ZMW ' . number_format($expected, 2),
        ];
    }

    private function qualityFinding(array $row): ?array
    {
        $issues = [];
        $severity = 'low';
        $raise = function (string $level) use (&$severity) {
            if (self::SEVERITIES[$level] > self::SEVERITIES[$severity]) {
                $severity = $level;
            }
        };

        if ($row['budget'] === null || $row['budget'] <= 0) {
            $issues[] = 'budget amount is missing or not positive';
            $raise('high');
        }

        if ($row['qty'] === null || $row['qty'] <= 0) {
            $issues[] = 'quantity is missing or not positive';
            $raise('high');
        }

        if ($row['kind'] === 'article' && ($row['cost'] === null || $row['cost'] <= 0)) {
            $issues[] = 'unit cost is missing';
            $raise('medium');
        }

        if ($row['bu'] === '' || $row['cc'] === '') {
            $issues[] = 'business unit or cost unit is missing';
            $raise('medium');
        }

        if ($row['advertised'] !== null && $row['execution'] !== null && $row['execution'] < $row['advertised']) {
            $issues[] = 'contract execution is before the tender is advertised';
            $raise('medium');
        }

        if ($row['execution'] !== null && $row['completion'] !== null && $row['completion'] < $row['execution']) {
            $issues[] = 'contract completion is before execution';
            $raise('medium');
        }

        if ($row['plan_year'] > 0) {
            foreach (['advertised' => 'tender date', 'execution' => 'execution date', 'completion' => 'completion date'] as $key => $label) {
                if ($row[$key] === null) {
                    continue;
                }

                $year = (int)date('Y', $row[$key]);

                if ($year < $row['plan_year'] - 2 || $year > $row['plan_year'] + 10) {
                    $issues[] = $label . ' (' . $year . ') is far from the ' . $row['plan_year'] . ' plan';
                }
            }
        }

        if ($row['procurement'] === '') {
            $issues[] = 'procurement description is empty';
        }

        if ($issues === []) {
            return null;
        }

        return [$severity, (float)count($issues), ucfirst(implode('; ', $issues)) . '.', count($issues) . ' issue' . (count($issues) === 1 ? '' : 's')];
    }

    /**
     * Business units whose total stands out, or that rest on one very large item.
     *
     * @param array<int, array<string, mixed>> $units
     */
    private function unitFindings(array $units, float $grandTotal): array
    {
        $logs = [];

        foreach ($units as $unit) {
            if ($unit['budget'] > 0) {
                $logs[] = log10($unit['budget']);
            }
        }

        $stats = count($logs) >= self::MIN_UNIT_PEERS ? $this->describe($logs) : null;
        $list = [];

        foreach ($units as $unit) {
            $flags = [];
            $z = null;

            if ($stats !== null && $stats['mad'] > 0 && $unit['budget'] > 0) {
                $z = 0.6745 * (log10($unit['budget']) - $stats['median']) / $stats['mad'];

                if ($z >= 3.5) {
                    $flags[] = 'Total far above other units';
                }
            }

            $topShare = $unit['budget'] > 0 ? $unit['top'] / $unit['budget'] * 100 : 0.0;

            if ($unit['items'] >= 3 && $topShare >= 80) {
                $flags[] = 'One item is ' . round($topShare) . '% of the unit\'s budget';
            }

            $list[] = $unit + [
                'share' => $grandTotal > 0 ? round($unit['budget'] / $grandTotal * 100, 1) : 0.0,
                'top_share' => round($topShare, 1),
                'z' => $z === null ? null : round($z, 1),
                'flags' => $flags,
            ];
        }

        usort($list, fn (array $a, array $b) => (count($b['flags']) <=> count($a['flags'])) ?: ($b['budget'] <=> $a['budget']));

        return $list;
    }

    /**
     * First-digit distribution of the amounts against Benford's law.
     *
     * @param array<int, int> $digits
     */
    private function benford(array $digits): array
    {
        $n = array_sum($digits);
        $result = ['n' => $n, 'digits' => [], 'mad' => null, 'verdict' => null];

        if ($n < 200) {
            return $result;
        }

        $mad = 0.0;

        foreach ($digits as $digit => $count) {
            $expected = log10(1 + 1 / $digit);
            $actual = $count / $n;
            $mad += abs($actual - $expected);
            $result['digits'][$digit] = ['actual' => round($actual * 100, 1), 'expected' => round($expected * 100, 1)];
        }

        $mad /= 9;
        $result['mad'] = round($mad, 4);
        $result['verdict'] = match (true) {
            $mad < 0.006 => 'close conformity',
            $mad < 0.012 => 'acceptable conformity',
            $mad < 0.015 => 'marginal conformity',
            default => 'nonconformity',
        };

        return $result;
    }

    // ---------------------------------------------------------------------------------- helpers

    /** @param float[] $values */
    private function describe(array $values): array
    {
        $median = $this->median($values);
        $deviations = array_map(fn (float $value) => abs($value - $median), $values);

        return ['median' => $median, 'mad' => $this->median($deviations), 'n' => count($values)];
    }

    /** @param float[] $values */
    private function median(array $values): float
    {
        sort($values);
        $n = count($values);
        $middle = intdiv($n, 2);

        return $n % 2 === 1 ? (float)$values[$middle] : ((float)$values[$middle - 1] + (float)$values[$middle]) / 2;
    }

    private function times(float $factor): string
    {
        return $factor >= 100 ? number_format($factor, 0) : number_format($factor, 1);
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }
}
