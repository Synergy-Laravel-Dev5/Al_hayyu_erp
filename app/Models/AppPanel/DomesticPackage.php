<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DomesticPackage extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_domestic_packages';

    protected $guarded = [];

    public function getTypeAttribute()
    {
        return 'domestic';
    }

    public function hgo()
    {
        return $this->belongsTo(User::class, 'hgo_id');
    }
}
