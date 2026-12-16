<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off move: every submission of the 2026 plan (version 1) belongs to the 2027 budget year, so it
 * becomes 2027 version 1. Plan year and version (budget_year / budget_version) and the saved-in
 * columns (annual_tag / version) are all set, so the pages and the aggregation views agree.
 *
 * The old values are kept in submissions_plan_move_bak (id plus the four columns) so down() can put
 * them back. created_at and updated_at are not touched. Drop the table once the move is accepted.
 */
return new class extends Migration {
    private const BACKUP = 'submissions_plan_move_bak';

    public function up(): void
    {
        $planned = Schema::hasColumn('submissions', 'budget_year') && Schema::hasColumn('submissions', 'budget_version');
        $match = $this->match($planned);

        if (!Schema::hasTable(self::BACKUP)) {
            $columns = $planned ? 'id, annual_tag, version, budget_year, budget_version' : 'id, annual_tag, version';

            DB::statement('CREATE TABLE ' . self::BACKUP . " AS SELECT {$columns} FROM submissions WHERE {$match}");
        }

        $values = ['annual_tag' => '2027', 'version' => '1'];

        if ($planned) {
            $values += ['budget_year' => '2027', 'budget_version' => '1'];
        }

        DB::table('submissions')->whereRaw($match)->update($values);
    }

    public function down(): void
    {
        if (!Schema::hasTable(self::BACKUP)) {
            return;
        }

        $planned = Schema::hasColumn(self::BACKUP, 'budget_year');
        $columns = $planned ? ['annual_tag', 'version', 'budget_year', 'budget_version'] : ['annual_tag', 'version'];
        $set = implode(', ', $columns);
        $from = implode(', ', array_map(fn ($column) => 'b.' . $column, $columns));

        DB::statement(
            "UPDATE submissions s SET ({$set}) = (SELECT {$from} FROM " . self::BACKUP . ' b WHERE b.id = s.id)'
            . ' WHERE EXISTS (SELECT 1 FROM ' . self::BACKUP . ' b WHERE b.id = s.id)'
        );

        Schema::drop(self::BACKUP);
    }

    /** The rows of plan 2026 version 1, read the way every page reads the plan. */
    private function match(bool $planned): string
    {
        $year = $planned ? 'COALESCE(budget_year, annual_tag)' : 'annual_tag';
        $version = $planned ? 'COALESCE(budget_version, version)' : 'version';

        return "{$year} = '2026' AND {$version} = '1'";
    }
};
