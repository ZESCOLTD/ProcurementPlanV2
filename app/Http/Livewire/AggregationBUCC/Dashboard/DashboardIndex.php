<?php

namespace App\Http\Livewire\AggregationBUCC\Dashboard;

use App\Http\Livewire\Aggregation\Concerns\ShowsAggregationDashboard;
use Livewire\Component;

class DashboardIndex extends Component
{
    use ShowsAggregationDashboard;

    protected function family(): string
    {
        return 'bucc';
    }
}
