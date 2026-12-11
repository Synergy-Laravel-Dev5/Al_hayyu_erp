<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HotelAccommodation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hotel_accommodations';

    protected $fillable = [
        'company_id',
        'hotel_name',
        'accommodation_type',
        'address',
        'city_id',
        'city_name',
        'concern_person',
        'contact_no',
        'floor_no',
        'room_type',
        'number_of_rooms',
        'room_numbers',
        'floor_details',
        'room_no',
        'google_map_link',
        'agreement_file',
        'tasreeh_file',
        'tasneef_file',
        'curukey_file',
        'hotel_card_file',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'room_numbers' => 'array',
        'floor_details' => 'array',
        'number_of_rooms' => 'integer',
    ];

    /**
     * Standard list of Room Types across the system.
     */
    public const ROOM_TYPES = [
        'Single',
        'Double',
        'Triple',
        'Quad',
        'Quint',
        'Sharing',
        'Suite',
    ];

    /**
     * Relationship with Company.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Relationship with City.
     */
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    /**
     * Relationship with User (Creator).
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Helper to get city name.
     */
    public function getCityDisplayAttribute(): string
    {
        if ($this->city) {
            return $this->city->name;
        }
        return $this->city_name ?? '—';
    }

    /**
     * File URL accessors.
     */
    public function getAgreementUrlAttribute(): ?string
    {
        return $this->agreement_file ? asset($this->agreement_file) : null;
    }

    public function getTasreehUrlAttribute(): ?string
    {
        return $this->tasreeh_file ? asset($this->tasreeh_file) : null;
    }

    public function getTasneefUrlAttribute(): ?string
    {
        return $this->tasneef_file ? asset($this->tasneef_file) : null;
    }

    public function getCurukeyUrlAttribute(): ?string
    {
        return $this->curukey_file ? asset($this->curukey_file) : null;
    }

    public function getHotelCardUrlAttribute(): ?string
    {
        return $this->hotel_card_file ? asset($this->hotel_card_file) : null;
    }
}
