<?php

namespace App\Support\SubmissionUpload;

use App\Models\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Saves the rows that passed the checks, one small chunk per call so the page can show real progress.
 * Each chunk is one transaction, so a failure never leaves half a chunk behind, and the same chunk
 * can simply be tried again.
 */
class Committer
{
    public const CHUNK = 250;

    public const MODES = ['overwrite', 'skip', 'new'];

    public function __construct(private readonly Staging $staging)
    {
    }

    /**
     * What happens to one checked row.
     *
     *  overwrite  rows that match a saved record update it; of rows repeated in the file only the last counts
     *  skip       rows that match a saved record, and the 2nd+ copy of a row in the file, are left out
     *  new        every row is saved as a new record
     *
     * @return 'insert'|'update'|'skip'
     */
    public static function decide(array $row, string $mode): string
    {
        $saved = ($row['db'] ?? null) !== null;

        return match ($mode) {
            'new' => 'insert',
            'skip' => ($saved || !empty($row['rep'])) ? 'skip' : 'insert',
            default => !empty($row['sup']) ? 'skip' : ($saved ? 'update' : 'insert'),
        };
    }

    /**
     * What a mode would do with the whole file, from the tallies kept in the meta.
     *
     * @return array{insert: int, update: int, skip: int}
     */
    public static function outcome(array $combos, string $mode): array
    {
        $totals = ['insert' => 0, 'update' => 0, 'skip' => 0];

        foreach ($combos as $combo => $count) {
            $flags = substr((string)$combo, 1);

            $row = [
                'db' => ($flags[0] ?? '0') === '1' ? 1 : null,
                'rep' => ($flags[1] ?? '0') === '1',
                'sup' => ($flags[2] ?? '0') === '1',
            ];

            $totals[self::decide($row, $mode)] += (int)$count;
        }

        return $totals;
    }

    /** Who to record as the person who uploaded. */
    public static function audit(?Authenticatable $user): array
    {
        return [
            'man_no' => $user->man_no ?? null,
            'name' => $user->name ?? null,
            'bu_code' => $user->bu_code ?? null,
            'bu_name' => $user->bu_name ?? null,
            'cc_code' => $user->cc_code ?? null,
            'cc_name' => $user->cc_name ?? null,
            'directorate' => $user->directorate ?? null,
            'functional_section' => $user->functional_section ?? null,
        ];
    }

    /**
     * Save the next chunk.
     *
     * @return array{offset: int, rows: int, inserted: int, updated: int, skipped: int}
     */
    public function step(int $offset, string $mode, array $audit): array
    {
        if (!in_array($mode, self::MODES, true)) {
            $mode = 'overwrite';
        }

        [$rows, $next] = $this->staging->read('ok.jsonl', $offset, self::CHUNK);

        $inserts = [];
        $updates = [];
        $skipped = 0;

        foreach ($rows as $row) {
            match (self::decide($row, $mode)) {
                'insert' => $inserts[] = $row['d'],
                'update' => $updates[] = $row,
                default => $skipped++,
            };
        }

        $now = now()->format('Y-m-d H:i:s');
        $updated = 0;

        DB::transaction(function () use (&$inserts, $updates, $audit, $now, &$updated) {
            $by = fn(string $prefix) => [
                $prefix . '_by_man_no' => $audit['man_no'] ?? null,
                $prefix . '_by_name' => $audit['name'] ?? null,
                $prefix . '_by_bu_code' => $audit['bu_code'] ?? null,
                $prefix . '_by_bu_name' => $audit['bu_name'] ?? null,
                $prefix . '_by_cc_code' => $audit['cc_code'] ?? null,
                $prefix . '_by_cc_name' => $audit['cc_name'] ?? null,
                $prefix . '_by_directorate' => $audit['directorate'] ?? null,
                $prefix . '_by_functional_section' => $audit['functional_section'] ?? null,
            ];

            foreach ($updates as $row) {
                // The calendar year and version belong to the record and are not touched. The budget
                // year / version columns (when present) are refreshed to the plan this upload was for.
                $changed = Submission::query()
                    ->whereKey($row['db'])
                    ->update(Arr::except($row['d'], ['annual_tag', 'version']) + $by('updated'));

                if ($changed > 0) {
                    $updated++;
                } else {
                    // Deleted since the file was checked: keep the row rather than lose it
                    $inserts[] = $row['d'];
                }
            }

            foreach (array_chunk($inserts, self::CHUNK) as $batch) {
                Submission::query()->insert(array_map(
                    fn(array $data) => $data + $by('created') + ['created_at' => $now, 'updated_at' => $now],
                    $batch
                ));
            }
        });

        return [
            'offset' => $next,
            'rows' => count($rows),
            'inserted' => count($inserts),
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }
}
