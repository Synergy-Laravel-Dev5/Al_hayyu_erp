<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccommodationDocument extends Model
{
    use HasFactory;

    protected $table = 'accommodation_documents';

    protected $fillable = [
        'user_id',
        'hajj_year',
        'hajj_season_id',
        'azizia_agreement',
        'azizia_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
