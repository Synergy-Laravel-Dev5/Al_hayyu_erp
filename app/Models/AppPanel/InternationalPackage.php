<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternationalPackage extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_international_packages';

    protected $guarded = [];

    public function getTypeAttribute()
    {
        return 'international';
    }

    public function hgo()
    {
        return $this->belongsTo(User::class, 'hgo_id');
    }
}
