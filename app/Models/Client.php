<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company_id',
        'company_name',
        'account_client_id',
        'passport_number',
        'cnic',
        'phone',
        'type',
        'status',
        'package_id'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function accountClient()
    {
        return $this->belongsTo(AccountClient::class, 'account_client_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    protected static function booted()
    {
        static::saving(function ($client) {
            foreach (['name', 'company_name', 'passport_number'] as $field) {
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

    public function getNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCompanyNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPassportNumberAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }
}
