<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdditionalFacility extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'amount',
        'description',
    ];

    protected $casts = [
        'amount' => 'float',
    ];

    public function client()
    {
        return $this->belongsTo(AccountClient::class, 'client_id');
    }
}
