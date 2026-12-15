<?php

namespace App\Console\Commands;

use App\Support\Directorates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fills submissions.directorate from the organogram, one business unit / cost centre at a time.
 * The directorate and BU/CC aggregation pages group by that column.
 */
class StampSubmissionDirectorates extends Command
{
    protected $signature = 'submissions:stamp-directorate {--all : Also overwrite rows that already have a directorate} {--dry-run : Only report what would change}';

    protected $description = 'Set the directorate of submissions from their business unit and cost centre (organogram)';

    public function handle(): int
    {
        $units = DB::table('submissions')
            ->when(!$this->option('all'), fn ($query) => $query->whereNull('directorate'))
            ->whereNotNull('bu_code')
            ->selectRaw('bu_code, cc_code, COUNT(*) AS item_count')
            ->groupBy('bu_code', 'cc_code')
            ->get();

        $updated = 0;
        $unresolved = 0;

        foreach ($units as $unit) {
            $directorate = Directorates::forUnit($unit->bu_code, $unit->cc_code);

            if ($directorate === null) {
                $unresolved += (int)$unit->item_count;

                continue;
            }

            if ($this->option('dry-run')) {
                $updated += (int)$unit->item_count;

                continue;
            }

            $updated += DB::table('submissions')
                ->where('bu_code', $unit->bu_code)
                ->when($unit->cc_code === null, fn ($query) => $query->whereNull('cc_code'), fn ($query) => $query->where('cc_code', $unit->cc_code))
                ->when(!$this->option('all'), fn ($query) => $query->whereNull('directorate'))
                ->update(['directorate' => $directorate]);
        }

        $this->info(($this->option('dry-run') ? 'Would set' : 'Set') . " the directorate of {$updated} submission(s); {$unresolved} could not be matched to the organogram.");

        return self::SUCCESS;
    }
}
