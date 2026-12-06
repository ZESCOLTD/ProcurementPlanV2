<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganogramMappingView extends Model
{
    use HasFactory;

    protected $connection = 'oracle_phris';
    protected $table  = 'organogram_mapping_view';
}
