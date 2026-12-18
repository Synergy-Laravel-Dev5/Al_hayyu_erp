<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountClient extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'account_clients';

    protected $fillable = [
        'agent_id',
        'name',
        'cnic',
        'application_no',
        'receipt_no',
        'hgomis_app_no',
        'passport_no',
        'package_amount',
        'mora_percentage',
        'mora_guarantee',
        'refund_amount',
        'balance',
        'gender',
        'city',
        'province',
        'nationality',
        'phone_number',
        'whatsapp_number',
        'package_category',
        'package_duration',
        'package_days',
        'package_name',
        'departure_from',
        'arrival_from',
        'remarks',
        'payment_plan',
        'is_refunded',
    ];

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'agent_id');
    }

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'agent_id');
    }

    public function transactions()
    {
        return $this->hasMany(AgentTransaction::class, 'client_id');
    }

    protected static function booted()
    {
        static::saving(function ($client) {
            $uppercaseFields = [
                'name', 'passport_no', 'city', 'province', 'nationality',
                'gender', 'package_category', 'package_name', 'departure_from',
                'arrival_from', 'payment_plan', 'remarks', 'receipt_no', 'hgomis_app_no'
            ];
            foreach ($uppercaseFields as $field) {
                if (!empty($client->{$field}) && is_string($client->{$field})) {
                    $client->{$field} = mb_strtoupper(trim($client->{$field}));
                }
            }
            if (!empty($client->cnic)) {
                $client->cnic = formatCnic($client->cnic);
            }
        });
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    public function payments()
    {
        return $this->hasMany(AccountClientPayment::class, 'client_id');
    }

    public function additionalFacilities()
    {
        return $this->hasMany(AdditionalFacility::class, 'client_id');
    }

    public function getNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPassportNoAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCityAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getProvinceAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPackageNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPaymentPlanAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }
}
