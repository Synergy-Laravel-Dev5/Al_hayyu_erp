<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ZoneDocument extends Model
{
    use HasFactory;

    protected $table = 'zone_documents';

    protected $fillable = [
        'user_id',
        'hajj_year',
        'hajj_season_id',
        'zone_camp_agreement_1',
        'zone_camp_voucher_1',
        'zone_camp_agreement_2',
        'zone_camp_voucher_2',
        'zone_camp_agreement_3',
        'zone_camp_voucher_3',
        'zone_camp_agreement_4',
        'zone_camp_voucher_4',
        'zone_camp_agreement_5',
        'zone_camp_voucher_5',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
