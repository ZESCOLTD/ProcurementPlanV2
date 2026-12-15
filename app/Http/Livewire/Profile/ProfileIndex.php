<?php

namespace App\Http\Livewire\Profile;

use App\Models\Submission;
use App\Models\User;
use App\Support\Access;
use App\Support\SubmissionActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * "My profile": the signed-in user's own details and own submission activity.
 *
 * It is read-only on purpose. Identity and organisation details are synced from PHCMS (HR) and
 * the password lives in Active Directory, so changing them here would be overwritten or ignored.
 *
 * Anyone signed in can open a colleague's profile (/profile/{man no}) and sees the public part:
 * name, job title, organisation, email and submission activity. Employment details, NRC, date of
 * birth and phone number are private: they are only rendered when the viewer is the owner (or holds
 * the profiles.view-all permission, e.g. a Super Admin), and the view never receives them otherwise.
 * Whoever holds submissions.manage-all can also review and delete that person's submissions.
 */
class ProfileIndex extends Component
{
    private const RECENT = 10;

    /** Visible to the owner only. */
    private const PRIVATE_FIELDS = [
        'mobile_no', 'nrc', 'dob', 'sex', 'group_type', 'contract_type', 'con_wef_date', 'con_wet_date',
        'con_st_code', 'job_code',
    ];

    #[Locked]
    public ?int $userId = null;

    public function mount(?string $manNo = null): void
    {
        $viewer = Auth::user();
        $manNo = trim((string)$manNo);

        if ($manNo === '' || ($viewer && (string)$viewer->man_no === $manNo)) {
            $this->userId = $viewer?->getKey();

            return;
        }

        $found = User::query()->where('man_no', $manNo)->first();

        abort_if(! $found, 404);

        $this->userId = $found->getKey();
    }

    /** The submissions manager deleted something: listening is enough to make this card recount. */
    #[On('submissions-changed')]
    public function refreshActivity(): void
    {
    }

    public function render()
    {
        $viewer = Auth::user();
        $isOwner = $viewer && $this->userId !== null && (int)$viewer->getKey() === $this->userId;
        $user = $isOwner ? $viewer : User::query()->find($this->userId);

        abort_if(! $user, 404);

        $manNo = trim((string)($user->man_no));
        $seeAll = $isOwner || Access::allows($viewer, 'profiles.view-all');
        $manageAll = ! $isOwner && $manNo !== '' && Access::allows($viewer, 'submissions.manage-all');

        return view('livewire.profile.profile-index', [
            'isOwner' => $isOwner,
            'seeAll' => $seeAll,
            'canManageSubmissions' => $isOwner || $manageAll,
            'user' => $this->present($user, $seeAll),
            'initials' => $this->initials((string)($user?->name ?: $user?->username)),
            'status' => $this->status($user),
            'roles' => $this->roles($user),
            'hasManNo' => $manNo !== '',
            'activity' => $manNo !== '' ? $this->activity($manNo) : null,
            'recent' => $manNo !== '' ? $this->recent($manNo) : collect(),
        ]);
    }

    /** Private fields are stripped unless the viewer may see everything. */
    private function present(User $user, bool $seeAll): User
    {
        if ($seeAll) {
            return $user;
        }

        $copy = $user->replicate();

        foreach (self::PRIVATE_FIELDS as $field) {
            $copy->setAttribute($field, null);
        }

        return $copy;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }

    /** @return array{label:string, class:string, note:?string} */
    private function status($user): array
    {
        $until = null;

        if (filled($user?->banned_until)) {
            try {
                $until = Carbon::parse($user->banned_until);
            } catch (Throwable) {
                $until = null;
            }
        }

        if ($until && $until->isFuture()) {
            return ['label' => 'Suspended', 'class' => 'danger', 'note' => 'until ' . $until->format('d M Y H:i')];
        }

        if ($user?->is_banned && !$until) {
            return ['label' => 'Suspended', 'class' => 'danger', 'note' => null];
        }

        return ['label' => 'Active', 'class' => 'success', 'note' => null];
    }

    /** @return string[] */
    private function roles($user): array
    {
        try {
            return $user && method_exists($user, 'getRoleNames')
                ? $user->getRoleNames()->map(fn($role) => (string)$role)->all()
                : [];
        } catch (Throwable) {
            return [];
        }
    }

    /** Totals for everything this person has uploaded or typed in. */
    private function activity(string $manNo): array
    {
        $kinds = SubmissionActivity::kinds();
        $columns = '';

        foreach ($kinds as $kind) {
            $columns .= ", SUM(CASE WHEN {$kind}_code IS NOT NULL THEN 1 ELSE 0 END) AS {$kind}_count";
        }

        $row = Submission::query()
            ->where('created_by_man_no', $manNo)
            ->selectRaw('COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, '
                . 'MIN(created_at) AS first_at, MAX(created_at) AS last_at' . $columns)
            ->first();

        $activity = [
            'items' => (int)($row->item_count ?? 0),
            'budget' => (float)($row->budget_sum ?? 0),
            'first' => $this->date($row->first_at ?? null),
            'last' => $this->date($row->last_at ?? null),
            'kinds' => [],
        ];

        foreach ($kinds as $kind) {
            $activity['kinds'][$kind] = (int)($row->{$kind . '_count'} ?? 0);
        }

        return $activity;
    }

    private function recent(string $manNo)
    {
        return Submission::query()
            ->where('created_by_man_no', $manNo)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(self::RECENT)
            ->get()
            ->map(function (Submission $row) {
                $kind = match (true) {
                    filled($row->article_code) => 'article',
                    filled($row->account_code) => 'account',
                    filled($row->project_code) => 'project',
                    default => 'other',
                };

                $description = $kind === 'article'
                    ? ($row->article_description ?: $row->procurement_description)
                    : $row->procurement_description;

                return [
                    'id' => $row->getKey(),
                    'kind' => $kind,
                    'code' => trim((string)($row->{$kind . '_code'} ?? '')),
                    'description' => trim((string)$description),
                    'budget' => (float)$row->budget_amount,
                    'unit' => trim((string)$row->bu_name),
                    'year' => trim((string)($row->budget_year ?: $row->annual_tag)),
                    'at' => $this->date($row->created_at),
                ];
            })
            ->values();
    }

    private function date($value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
