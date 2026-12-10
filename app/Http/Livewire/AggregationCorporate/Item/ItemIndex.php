<?php

namespace App\Http\Livewire\AggregationCorporate\Item;

use App\Http\Livewire\AggregationCorporate\Concerns\ListsCorporateAggregation;
use App\Support\ListFilter;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemIndex extends Component
{
    use WithPagination;
    use ListsCorporateAggregation;

    #[Url(as: 'bu', except: '')]
    public string $searchTermBusinessUnit = '';

    #[Url(as: 'cc', except: '')]
    public string $searchTermCostUnit = '';

    protected function level(): string
    {
        return 'item';
    }

    public function updatingSearchTermBusinessUnit(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermCostUnit(): void
    {
        $this->resetPage();
    }

    protected function filterProperties(): array
    {
        return ['searchTerm', 'plan', 'searchTermBusinessUnit', 'searchTermCostUnit'];
    }

    protected function filters(): array
    {
        return [
            'search' => $this->searchTerm,
            'plan' => $this->plan,
            'businessUnit' => $this->searchTermBusinessUnit,
            'costUnit' => $this->searchTermCostUnit,
        ];
    }

    protected function filterCounts(): array
    {
        return [
            'searchTerm' => ListFilter::count($this->searchTerm),
            'searchTermBusinessUnit' => ListFilter::count($this->searchTermBusinessUnit),
            'searchTermCostUnit' => ListFilter::count($this->searchTermCostUnit),
        ];
    }
}
