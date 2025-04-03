<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Model;

class CapexTransaction extends Model
{
    protected $connection = "budget_system";
    protected $table = "capex_zesco_fund";


    public function directorate()
    {
        return $this->belongsTo(Directorate::class, 'directorate_id', 'id');//one to one
    }
}
