<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Support\ActiveScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The plan and directorate pickers in the top bar. The choice is kept in the session and read by
 * every page (see ActiveScope), then the browser goes back to the page it was on.
 */
class ScopeController extends Controller
{
    /** Query string values that belong to the old selection or to a page of the old results. */
    private const DROPPED_QUERY = ['plan', 'directorate', 'page', 'bu', 'cc', 'staff'];

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['nullable', 'string', 'max:50'],
            'directorate' => ['nullable', 'string', 'max:255'],
        ]);

        if (array_key_exists('plan', $data) && filled($data['plan'])) {
            [$year, $version] = array_pad(explode('|', trim($data['plan']), 2), 2, '');

            // Only a plan that exists can be selected; year and version are read back from the database.
            $budget = Budget::query()
                ->where('year', (int)$year)
                ->where('version', (int)$version)
                ->first();

            abort_if(!$budget, 422, 'Unknown plan.');

            session()->put(['current_budget' => $budget->year, 'version' => $budget->version]);
        }

        if ($request->has('directorate')) {
            $directorate = trim((string)($data['directorate'] ?? ''));

            abort_if($directorate !== '' && !ActiveScope::isKnownDirectorate($directorate), 422, 'Unknown directorate.');

            ActiveScope::setDirectorate($directorate);
        }

        return redirect()->to($this->backTo($request));
    }

    /** The page the person was on, without the filters of the previous selection (and without the page number). */
    private function backTo(Request $request): string
    {
        $previous = url()->previous();
        $parts = parse_url($previous);

        // Only ever go back inside this site.
        if (($parts['host'] ?? $request->getHost()) !== $request->getHost()) {
            return route('home');
        }

        $path = ($parts['path'] ?? '/') ?: '/';

        // A page that only makes sense for the old plan (an edit form, an upload in progress) goes to its list.
        if (preg_match('#/(create|edit|upload)(/|$)#', $path)) {
            return route('home');
        }

        parse_str($parts['query'] ?? '', $query);
        $query = array_diff_key($query, array_flip(self::DROPPED_QUERY));

        return $path . ($query ? '?' . http_build_query($query) : '');
    }
}
