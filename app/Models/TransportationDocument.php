<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransportationDocument extends Model
{
    use HasFactory;

    protected $table = 'transportation_documents';

    protected $fillable = [
        'user_id',
        'hajj_year',
        'hajj_season_id',
        'makkah_madina_makkah_agreement',
        'makkah_madina_makkah_voucher',
        'madina_makkah_madina_agreement',
        'madina_makkah_madina_voucher',
        'jeddah_agreement',
        'jeddah_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
        'madina_airport_agreement',
        'madina_airport_voucher',
        'makkah_hotel_agreement',
        'makkah_hotel_voucher',
        'madina_hotel_agreement',
        'madina_hotel_voucher',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
