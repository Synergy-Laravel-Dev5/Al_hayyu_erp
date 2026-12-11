<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HajjPackage extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_hajj_packages';

    protected $guarded = [];

    protected $casts = [
        'requirements' => 'array',
    ];

    public function getTypeAttribute()
    {
        return 'hajj';
    }

    public function hgo()
    {
        return $this->belongsTo(User::class, 'hgo_id');
    }
}
