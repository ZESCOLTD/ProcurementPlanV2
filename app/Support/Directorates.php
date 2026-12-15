<?php

namespace App\Support;

use App\Models\BudgetSystem\OrganogramMappingView;
use Throwable;

/**
 * The directorate a business unit / cost centre belongs to, read from the organogram (its first
 * level: "Power Generation", "Distribution and Customer Services" ...).
 *
 * submissions.directorate is the directorate the item was planned for. It is stamped from the
 * business unit and cost centre when an item is saved or uploaded, and filled in for older rows by
 * the submissions:stamp-directorate command. The organogram lives on another database, so the
 * lookup is loaded once per request and every failure only means "no directorate known".
 */
class Directorates
{
    /** @var array<string, string>|null "bu|cc" => directorate */
    private static ?array $byUnit = null;

    /** @var array<string, string>|null bu => the directorate most of its cost centres belong to */
    private static ?array $byBusinessUnit = null;

    /** The directorate of a unit: its cost centre's if known, else the one its business unit mostly belongs to. */
    public static function forUnit(mixed $businessUnit, mixed $costUnit = null): ?string
    {
        self::load();

        $bu = trim((string)$businessUnit);
        $cc = trim((string)$costUnit);

        if ($bu === '') {
            return null;
        }

        return self::$byUnit[$bu . '|' . $cc] ?? self::$byBusinessUnit[$bu] ?? null;
    }

    /** Organogram names tidied so the same directorate is always spelled the same way. */
    public static function clean(mixed $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', str_replace('&', ' and ', (string)$name)) ?? '');

        if ($name === '' || strcasecmp($name, 'undefined') === 0) {
            return null;
        }

        return $name;
    }

    /** Forget what was loaded (after the organogram changed, and in tests). */
    public static function forget(): void
    {
        self::$byUnit = null;
        self::$byBusinessUnit = null;
    }

    private static function load(): void
    {
        if (self::$byUnit !== null) {
            return;
        }

        self::$byUnit = [];
        self::$byBusinessUnit = [];

        try {
            $rows = OrganogramMappingView::query()->get(['bu_code', 'cc_code', 'level_1']);
        } catch (Throwable) {
            return; // organogram database not reachable: nothing can be resolved right now
        }

        $counts = [];

        foreach ($rows as $row) {
            $directorate = self::clean($row->level_1);
            $bu = trim((string)$row->bu_code);

            if ($directorate === null || $bu === '') {
                continue;
            }

            self::$byUnit[$bu . '|' . trim((string)$row->cc_code)] = $directorate;
            $counts[$bu][$directorate] = ($counts[$bu][$directorate] ?? 0) + 1;
        }

        foreach ($counts as $bu => $directorates) {
            arsort($directorates);
            self::$byBusinessUnit[$bu] = (string)array_key_first($directorates);
        }
    }
}
