<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $table = 'al_afuw_pages';

    protected $fillable = [
        'slug',
        'title',
        'content',
    ];
}
