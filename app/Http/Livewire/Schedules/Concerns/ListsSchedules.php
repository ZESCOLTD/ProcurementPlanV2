<?php

namespace App\Http\Livewire\Schedules\Concerns;

use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use App\Support\ScheduleExporter;
use App\Support\ScheduleList;
use Livewire\Attributes\Url;

/**
 * What the Schedules pages share. The component names its level() and view() and uses
 * WithPagination itself; the table and the Excel download are both built by ScheduleList.
 */
trait ListsSchedules
{
    #[Url(except: '')]
    public string $searchTerm = '';

    public string $searchTermGroup = '';

    public string $searchTermSubGroup = '';

    public string $searchTermClass = '';

    /** "No" lists only the rows nobody has refined yet. */
    public string $searchTermRefined = '';

    /** One of ScheduleList::sortOptions(), e.g. "budget_amount:desc". Empty keeps the default order. */
    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    public ?string $codeGroup = null;

    public ?string $codeSubGroup = null;

    public ?string $codeClass = null;

    protected $paginationTheme = 'bootstrap';

    abstract protected function level(): string;

    abstract protected function viewName(): string;

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null): void
    {
        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
    }

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermGroup(): void
    {
        $this->searchTermSubGroup = '';
        $this->searchTermClass = '';
        $this->resetPage();
    }

    public function updatingSearchTermSubGroup(): void
    {
        $this->searchTermClass = '';
        $this->resetPage();
    }

    public function updatingSearchTermClass(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermRefined(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    /** The filter boxes, the route's codes and the sort, as ScheduleList takes them. */
    protected function filters(): array
    {
        return [
            'search' => $this->searchTerm,
            'group' => $this->searchTermGroup,
            'subGroup' => $this->searchTermSubGroup,
            'class' => $this->searchTermClass,
            'refined' => $this->searchTermRefined,
            'codeGroup' => $this->codeGroup,
            'codeSubGroup' => $this->codeSubGroup,
            'codeClass' => $this->codeClass,
            'sort' => $this->sort,
        ];
    }

    public function render()
    {
        $level = $this->level();
        $dataset = ScheduleList::ordered(ScheduleList::query($level, $this->filters()), $level, $this->sort)->paginate();

        $data = ['dataset' => $dataset, 'sortOptions' => ScheduleList::sortOptions($level)];

        if (in_array($level, ['subgroup', 'class', 'article'], true)) {
            $data['groups'] = ScheduleGroup::query()
                ->select(['code_group', 'code_group_description'])
                ->distinct()
                ->orderBy('code_group')
                ->get();
        }

        if (in_array($level, ['class', 'article'], true)) {
            $data['subgroups'] = ScheduleSubGroup::query()
                ->select(['code_subgroup', 'code_sub_group_description'])
                ->when($this->searchTermGroup !== '', fn ($query) => $query->where('code_group', $this->searchTermGroup))
                ->distinct()
                ->orderBy('code_subgroup')
                ->get();
        }

        if ($level === 'article') {
            $data['classes'] = ScheduleClass::query()
                ->select(['code_class', 'code_class_description'])
                ->when($this->searchTermGroup !== '', fn ($query) => $query->where('code_group', $this->searchTermGroup))
                ->when($this->searchTermSubGroup !== '', fn ($query) => $query->where('code_subgroup', $this->searchTermSubGroup))
                ->distinct()
                ->orderBy('code_class')
                ->get();
        }

        return view($this->viewName(), $data);
    }

    /** Everything the filters match, not just the page on screen (built and streamed at the download address). */
    public function download()
    {
        $token = ScheduleExporter::stash($this->level(), $this->filters());

        return $this->redirect(route('submission.export.download', $token, false));
    }
}
