<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UmrahPackage extends Model
{
    use SoftDeletes;

    protected $table = 'al_afuw_umrah_packages';

    protected $guarded = [];

    protected $casts = [
        'durations' => 'array',
        'requirements' => 'array',
    ];

    public function getTypeAttribute()
    {
        return 'umrah';
    }

    public function hgo()
    {
        return $this->belongsTo(User::class, 'hgo_id');
    }
}
