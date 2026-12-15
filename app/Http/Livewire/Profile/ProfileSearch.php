<?php

namespace App\Http\Livewire\Profile;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Small "find a colleague" box for the profile page: type a man number or part of a name and jump to
 * that person's profile. Only the public part of a profile is reachable this way (name, job title,
 * business unit, man number), and people without a man number are skipped because their profile
 * address needs one.
 */
class ProfileSearch extends Component
{
    private const MIN = 2;

    private const LIMIT = 8;

    public string $term = '';

    public function render()
    {
        $term = trim($this->term);

        return view('livewire.profile.profile-search', [
            'term' => $term,
            'tooShort' => $term !== '' && mb_strlen($term) < self::MIN,
            'results' => mb_strlen($term) >= self::MIN ? $this->find($term) : collect(),
        ]);
    }

    private function find(string $term)
    {
        // % and _ are LIKE wildcards; the box is for names and numbers, so they are simply dropped.
        $like = '%' . Str::lower(str_replace(['%', '_', '\\'], '', $term)) . '%';

        // Oracle stores '' as NULL, so a "<> ''" test is never true there; LENGTH(TRIM()) works on both.
        return User::query()
            ->whereNotNull('man_no')
            ->whereRaw('LENGTH(TRIM(man_no)) > 0')
            ->where(function ($query) use ($like) {
                $query->whereRaw('LOWER(man_no) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$like]);
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'man_no', 'name', 'job_title', 'bu_name'])
            ->map(fn(User $user) => [
                'man_no' => trim((string)$user->man_no),
                'name' => trim((string)$user->name) ?: trim((string)$user->man_no),
                'job_title' => trim((string)$user->job_title),
                'unit' => trim((string)$user->bu_name),
            ]);
    }
}
