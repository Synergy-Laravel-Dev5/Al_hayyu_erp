<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingHotel extends Model
{
    protected $fillable = [
        'booking_id',
        'location',
        'hotel_name',
        'no_of_nights',
        'check_in',
        'check_out',
        'room_type',
        'room_number',
        'allotment_basis',
        'meal_plan',
        'gender',
        'hijri_check_in',
        'hijri_check_out',
        'no_of_rooms',
        'male_beds',
        'female_beds',
        'male_rooms',
        'female_rooms',
        'hotel_voucher'
    ];

    protected $casts = [
        'no_of_nights' => 'integer',
        'no_of_rooms'  => 'integer',
        'male_beds'    => 'integer',
        'female_beds'  => 'integer',
        'male_rooms'   => 'integer',
        'female_rooms' => 'integer',
        'check_in'     => 'date',
        'check_out'    => 'date',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function setMaleBedsAttribute($value)
    {
        $val = (int) $value;
        $this->attributes['male_beds'] = $val;
        $this->attributes['male_rooms'] = $val;
    }

    public function setMaleRoomsAttribute($value)
    {
        $val = (int) $value;
        $this->attributes['male_rooms'] = $val;
        $this->attributes['male_beds'] = $val;
    }

    public function setFemaleBedsAttribute($value)
    {
        $val = (int) $value;
        $this->attributes['female_beds'] = $val;
        $this->attributes['female_rooms'] = $val;
    }

    public function setFemaleRoomsAttribute($value)
    {
        $val = (int) $value;
        $this->attributes['female_rooms'] = $val;
        $this->attributes['female_beds'] = $val;
    }

    protected static function booted()
    {
        static::saving(function ($hotel) {
            if (strtolower(trim($hotel->room_type ?? '')) === 'sharing') {
                $m = (int) ($hotel->male_beds ?? $hotel->male_rooms ?? 0);
                $f = (int) ($hotel->female_beds ?? $hotel->female_rooms ?? 0);
                if (($m + $f) > 0 && (empty($hotel->no_of_rooms) || (int)$hotel->no_of_rooms <= 0)) {
                    $hotel->no_of_rooms = $m + $f;
                }
            }
        });
    }
}
