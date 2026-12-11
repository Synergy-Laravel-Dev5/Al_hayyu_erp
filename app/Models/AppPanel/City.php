<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class City extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_cities';

    protected $fillable = [
        'name',
        'country',
        'status',
    ];
}
