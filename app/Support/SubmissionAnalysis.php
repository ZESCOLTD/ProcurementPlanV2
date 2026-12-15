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
 * Two passes over the plan's submissions are read straight from the database, one row at a time, so
 * memory stays small; the result is cached for a few minutes per plan.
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

    /** @param string $plan "year|version"; empty analyses all plans */
    public function __construct(private readonly string $plan = '')
    {
    }

    /** The analysis of the plan, from the cache when nothing has been submitted since. */
    public function report(bool $fresh = false): array
    {
        $key = 'submission-analysis:' . md5($this->plan) . ':' . $this->fingerprint();

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->analyse());
    }

    /** Changes whenever rows are added, edited or deleted, so a cached report is never stale. */
    private function fingerprint(): string
    {
        try {
            $row = $this->base()->selectRaw('COUNT(*) AS c, MAX(created_at) AS m, MAX(updated_at) AS u, SUM(budget_amount) AS b')->first();

            return md5(json_encode([$row->c ?? 0, $row->m ?? '', $row->u ?? '', $row->b ?? 0]));
        } catch (Throwable) {
            return (string)now()->format('YmdHi');
        }
    }

    private function base()
    {
        $query = Submission::query()->toBase();

        [$year, $version] = array_pad(explode('|', trim($this->plan), 2), 2, '');
        $year = trim($year);
        $version = trim($version);

        if ($year !== '') {
            $query->whereRaw(BudgetStamp::yearExpression() . ' = ?', [$year]);
        }

        if ($version !== '') {
            $query->whereRaw(BudgetStamp::versionExpression() . ' = ?', [$version]);
        }

        return $query;
    }

    /** Every row of the plan, one at a time, as a plain array. */
    private function rows(): \Generator
    {
        $columns = [
            'id', 'article_code', 'account_code', 'article_description', 'procurement_description',
            'bu_code', 'bu_name', 'cc_code', 'directorate', 'quantity', 'unit_cost', 'budget_amount',
            'unit_of_measure', 'currency', 'code_group', 'code_group_description',
            'tender_advertised_at', 'contract_execution_at', 'contract_completion_at',
            'created_by_man_no', 'created_by_name', 'created_at',
        ];

        $projects = EnsureProjectSubmissionsReady::isReady();

        if ($projects) {
            $columns[] = 'project_code';
        }

        $query = $this->base()->select($columns)->selectRaw(BudgetStamp::yearExpression() . ' AS plan_year')->orderBy('id');

        foreach ($query->cursor() as $row) {
            $kind = filled($row->article_code) ? 'article' : (filled($row->account_code) ? 'account' : ($projects && filled($row->project_code ?? null) ? 'project' : 'other'));
            $currency = strtoupper(trim((string)($row->currency ?? '')));

            yield [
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
                'uom' => strtoupper(trim((string)$row->unit_of_measure)),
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
    }

    private function time(mixed $value): ?int
    {
        if (blank($value)) {
            return null;
        }

        $time = strtotime((string)$value);

        return $time === false ? null : $time;
    }

    private function analyse(): array
    {
        // ---- pass 1: what is normal -----------------------------------------------------------
        $prices = [];
        $amounts = [];
        $copies = [];
        $units = [];
        $digits = array_fill(1, 9, 0);
        $rows = 0;
        $budget = 0.0;
        $directorateRows = [];
        $uploaderRows = [];

        foreach ($this->rows() as $row) {
            $rows++;
            $budget += $row['budget'] ?? 0;
            $directorateRows[$row['directorate'] ?: 'Not specified'] = ($directorateRows[$row['directorate'] ?: 'Not specified'] ?? 0) + 1;

            if ($row['by'] !== '') {
                $uploaderRows[$row['by']] = ($uploaderRows[$row['by']] ?? 0) + 1;
            }

            if ($row['kind'] === 'article' && $row['zmw'] && ($row['cost'] ?? 0) > 0) {
                $prices[$this->priceKey($row)][] = $row['cost'];
            }

            if ($row['zmw'] && ($row['budget'] ?? 0) > 0) {
                $amounts[$this->amountKey($row)][] = log10($row['budget']);

                if ($row['budget'] >= 1) {
                    $digit = (int)($row['budget'] / 10 ** floor(log10($row['budget'])));
                    $digits[max(1, min(9, $digit))]++;
                }
            }

            $copy = $this->copyKey($row);
            $copies[$copy] = ($copies[$copy] ?? 0) + 1;

            if ($row['bu'] !== '') {
                $unit = &$units[$row['bu']];
                $unit ??= ['code' => $row['bu'], 'name' => $row['bu_name'], 'directorate' => $row['directorate'], 'items' => 0, 'budget' => 0.0, 'top' => 0.0];
                $unit['items']++;
                $unit['budget'] += $row['budget'] ?? 0;
                $unit['top'] = max($unit['top'], $row['budget'] ?? 0);
                unset($unit);
            }
        }

        $priceStats = $this->statistics($prices, self::MIN_PRICE_PEERS);
        $amountStats = $this->statistics($amounts, self::MIN_AMOUNT_PEERS);
        unset($prices, $amounts);

        // ---- pass 2: who is far from it ------------------------------------------------------
        $findings = array_fill_keys(array_keys(self::CHECKS), []);
        $counts = array_fill_keys(array_keys(self::CHECKS), ['count' => 0, 'high' => 0, 'budget' => 0.0]);
        $flaggedIds = [];
        $flaggedBudget = 0.0;
        $flaggedDirectorate = [];
        $flaggedUploader = [];
        $uploaderNames = [];
        $seen = [];

        foreach ($this->rows() as $row) {
            $found = [];

            if (($finding = $this->priceFinding($row, $priceStats)) !== null) {
                $found['price'] = $finding;
            }

            if (($finding = $this->amountFinding($row, $amountStats)) !== null) {
                $found['amount'] = $finding;
            }

            if (($finding = $this->mathFinding($row)) !== null) {
                $found['math'] = $finding;
            }

            $copy = $this->copyKey($row);
            $seen[$copy] = ($seen[$copy] ?? 0) + 1;

            if ($copies[$copy] > 1) {
                $found['duplicates'] = [
                    $copies[$copy] >= 3 ? 'high' : 'medium',
                    (float)$copies[$copy],
                    'Copy ' . $seen[$copy] . ' of ' . $copies[$copy] . ' identical rows (same code, units, quantity, amount and description).',
                    $copies[$copy] . ' identical rows',
                ];
            }

            if (($finding = $this->qualityFinding($row)) !== null) {
                $found['quality'] = $finding;
            }

            if ($found === []) {
                continue;
            }

            foreach ($found as $check => [$severity, $score, $reason, $reference]) {
                $counts[$check]['count']++;
                $counts[$check]['budget'] += $row['budget'] ?? 0;

                if ($severity === 'high') {
                    $counts[$check]['high']++;
                }

                $findings[$check][] = [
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
            }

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

        // ---- order and trim ------------------------------------------------------------------
        $weight = self::SEVERITIES;
        $order = fn (array $a, array $b) => ($weight[$b['severity']] <=> $weight[$a['severity']])
            ?: ($b['score'] <=> $a['score'])
            ?: (($b['budget'] ?? 0) <=> ($a['budget'] ?? 0));

        $checks = [];
        $top = [];

        foreach ($findings as $check => $items) {
            usort($items, $order);
            $top = array_merge($top, array_slice($items, 0, 25));
            $checks[$check] = $counts[$check] + [
                'truncated' => count($items) > self::CAP,
                'items' => array_slice($items, 0, self::CAP),
            ];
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
                'high' => array_sum(array_column($counts, 'high')),
            ],
            'checks' => $checks,
            'top' => array_slice($top, 0, 12),
            'units' => $this->unitFindings($units, $budget),
            'benford' => $this->benford($digits),
            'directorates' => array_slice($directorates, 0, 20),
            'uploaders' => array_slice($uploaders, 0, 10),
        ];
    }

    // ---------------------------------------------------------------------------------- checks

    /** @return array{0: string, 1: float, 2: string, 3: string}|null severity, score, reason, reference */
    private function priceFinding(array $row, array $stats): ?array
    {
        if ($row['kind'] !== 'article' || !$row['zmw'] || ($row['cost'] ?? 0) <= 0) {
            return null;
        }

        $s = $stats[$this->priceKey($row)] ?? null;

        if ($s === null || $s['median'] <= 0) {
            return null;
        }

        $ratio = $row['cost'] / $s['median'];
        $factor = max($ratio, 1 / $ratio);
        $z = $s['mad'] > 0 ? 0.6745 * ($row['cost'] - $s['median']) / $s['mad'] : null;

        $flagged = $z !== null ? (abs($z) >= 3.5 && $factor >= 2) : $factor >= 3;

        if (!$flagged) {
            return null;
        }

        $severity = $factor >= 10 ? 'high' : ($factor >= 3 ? 'medium' : 'low');
        $direction = $ratio >= 1 ? 'higher' : 'lower';

        return [
            $severity,
            $factor,
            sprintf('Unit cost ZMW %s is %s times %s than the typical ZMW %s of the %d rows of this article.', number_format($row['cost'], 2), $this->times($factor), $direction, number_format($s['median'], 2), $s['n']),
            'Typical unit cost ZMW ' . number_format($s['median'], 2),
        ];
    }

    private function amountFinding(array $row, array $stats): ?array
    {
        if (!$row['zmw'] || ($row['budget'] ?? 0) <= 0) {
            return null;
        }

        $s = $stats[$this->amountKey($row)] ?? null;

        if ($s === null) {
            return null;
        }

        $typical = 10 ** $s['median'];
        $ratio = $row['budget'] / $typical;
        $z = $s['mad'] > 0 ? 0.6745 * (log10($row['budget']) - $s['median']) / $s['mad'] : null;

        $flagged = $z !== null ? ($z >= 3.5 && $ratio >= 5) : $ratio >= 10;

        if (!$flagged) {
            return null;
        }

        $severity = ($ratio >= 100 || ($z ?? 0) >= 7) ? 'high' : (($z ?? 0) >= 5 ? 'medium' : 'low');
        $where = $row['kind'] === 'article' ? ($row['group_name'] !== '' ? 'group ' . $row['group_name'] : 'its group') : ($row['kind'] === 'account' ? 'accounts' : 'projects');

        return [
            $severity,
            $ratio,
            sprintf('Amount ZMW %s is %s times the typical ZMW %s of %s (%d rows).', number_format($row['budget'], 2), $this->times($ratio), number_format($typical, 2), $where, $s['n']),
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
     * @param array<string, array<string, mixed>> $units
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

    private function priceKey(array $row): string
    {
        return $row['code'] . '|' . $row['uom'];
    }

    private function amountKey(array $row): string
    {
        return $row['kind'] === 'article' ? 'article|' . $row['group'] : $row['kind'];
    }

    private function copyKey(array $row): string
    {
        return md5(implode('|', [
            $row['kind'], $row['code'], $row['bu'], $row['cc'], $row['qty'], $row['budget'] === null ? '' : round($row['budget'], 2),
            strtolower($row['procurement']), $row['plan_year'],
        ]));
    }

    /**
     * Median, MAD and size of every group that has enough rows to say what is normal.
     *
     * @param array<string, float[]> $groups
     * @return array<string, array{median: float, mad: float, n: int}>
     */
    private function statistics(array $groups, int $minimum): array
    {
        $stats = [];

        foreach ($groups as $key => $values) {
            if (count($values) >= $minimum) {
                $stats[$key] = $this->describe($values);
            }
        }

        return $stats;
    }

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
