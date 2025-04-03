<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Model;

class OpexTransaction extends Model
{
    protected $connection = "budget_system";
    protected $table = "budget_transaction";


    public function directorate()
    {
        return $this->belongsTo(Directorate::class, 'directorate_id', 'id');//one to one
    }

}
