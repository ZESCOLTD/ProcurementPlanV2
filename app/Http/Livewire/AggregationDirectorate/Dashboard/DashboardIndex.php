<?php

namespace App\Http\Livewire\AggregationDirectorate\Dashboard;

use App\Http\Livewire\Aggregation\Concerns\ShowsAggregationDashboard;
use Livewire\Component;

class DashboardIndex extends Component
{
    use ShowsAggregationDashboard;

    protected function family(): string
    {
        return 'directorate';
    }
}
