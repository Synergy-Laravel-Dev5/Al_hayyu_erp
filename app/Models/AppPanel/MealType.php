<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MealType extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_meal_types';

    protected $fillable = [
        'name',
        'status',
    ];
}
