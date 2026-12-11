<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HajjSeason extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hajj_seasons';

    protected $fillable = [
        'name',
        'year',
        'is_active',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public static function getActiveSeason()
    {
        return static::where('is_active', true)->first()
            ?? static::orderBy('year', 'desc')->first();
    }
}
