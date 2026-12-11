<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingPerson extends Model
{
    protected $table = 'booking_persons';

    protected $fillable = [
        'booking_id',
        'full_name',
        'surname',
        'given_name',
        'father_name',
        'dob',
        'gender',
        'city',
        'blood_group',
        'passport_number',
        'passport_issue_date',
        'passport_expiry_date',
        'cnic',
        'hajj_app_no',
        'phone',
        'email',
        'cnic_front',
        'cnic_back',
        'passport_photo',
        'photo',
        'medical_certificate',
        'nominee_name',
        'nominee_relation',
        'nominee_cnic',
        'nominee_mobile',
        'marital_status',
        'fiqa',
        'whatsapp_number',
        'province',
        'district',
        'tehsil',
        'residential_address',
        'postal_address',
        'passport_type',
        'bank_name',
        'account_number',
        'iban',
    ];

    protected static function booted()
    {
        static::saving(function ($person) {
            $uppercaseFields = [
                'full_name', 'surname', 'given_name', 'father_name', 'gender', 'city', 'blood_group',
                'passport_number', 'hajj_app_no', 'nominee_name', 'nominee_relation',
                'marital_status', 'fiqa', 'province', 'district', 'tehsil',
                'residential_address', 'postal_address', 'passport_type', 'bank_name', 'iban'
            ];
            foreach ($uppercaseFields as $field) {
                if (!empty($person->{$field}) && is_string($person->{$field})) {
                    $person->{$field} = mb_strtoupper(trim($person->{$field}));
                }
            }
            if (!empty($person->cnic)) {
                $person->cnic = formatCnic($person->cnic);
            }
            if (!empty($person->nominee_cnic)) {
                $person->nominee_cnic = formatCnic($person->nominee_cnic);
            }
        });
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function travelGroups()
    {
        return $this->belongsToMany(
            TravelGroup::class,
            'travel_group_persons',
            'booking_person_id',
            'travel_group_id'
        )->withPivot('booking_id')->withTimestamps();
    }

    public function getAgeAttribute()
    {
        return $this->dob ? \Carbon\Carbon::parse($this->dob)->age : null;
    }

    public function getFullNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getSurnameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getGivenNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getFatherNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCityAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPassportNumberAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getHajjAppNoAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getNomineeNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getNomineeRelationAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getProvinceAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getDistrictAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getTehsilAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getResidentialAddressAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPostalAddressAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getMaritalStatusAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getFiqaAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getBloodGroupAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPassportTypeAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getBankNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getIbanAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getGenderAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    public function getNomineeCnicAttribute($value)
    {
        return formatCnic($value);
    }
}

