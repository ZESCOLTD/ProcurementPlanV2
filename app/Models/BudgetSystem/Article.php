<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $connection = 'oracle_phris';
    protected $table  = 'ARTICLES_VIEW';
}
