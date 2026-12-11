<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtherdDocument extends Model
{
    use HasFactory;

    protected $table = 'otherd_documents';

    protected $fillable = [
        'user_id',
        'hajj_year',
        'hajj_season_id',
        'roza_permit_agreement',
        'roza_permit_voucher',
        'zamzam_agreement',
        'zamzam_voucher',
        'qurbani_agreement',
        'qurbani_voucher',
        'zone_camp_agreement',
        'zone_camp_voucher',
        'spc_charges_agreement',
        'spc_charges_voucher',
        'visa_fee_agreement',
        'visa_fee_voucher',
        'rawdah_permits_agreement',
        'rawdah_permits_voucher',
        'ziarat_agreement',
        'ziarat_voucher',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
