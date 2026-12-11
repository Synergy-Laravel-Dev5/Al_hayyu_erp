<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportationRoute extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_transportation_routes';

    protected $fillable = [
        'name',
        'code',
        'status',
    ];
}
