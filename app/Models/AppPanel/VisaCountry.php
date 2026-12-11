<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VisaCountry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'al_afuw_visa_countries';

    protected $fillable = [
        'country_name',
        'country_code',
        'monument_image',
        'flag',
        'b2b_rate',
        'visa_fee',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['flag_url', 'monument_image_url'];

    public function getMonumentImageUrlAttribute(): ?string
    {
        if ($this->monument_image) {
            return asset('assets/images/visa_monuments/' . $this->monument_image);
        }

        return null;
    }

    public function getFlagUrlAttribute(): ?string
    {
        if ($this->flag) {
            return asset('assets/images/visa_flags/' . $this->flag);
        }

        if ($this->country_code) {
            return 'https://flagcdn.com/w80/' . strtolower($this->country_code) . '.png';
        }

        return null;
    }

    public function visaTypes()
    {
        return $this->hasMany(VisaType::class, 'visa_country_id');
    }

    public function applications()
    {
        return $this->hasManyThrough(
            VisaApplication::class,
            VisaType::class,
            'visa_country_id',
            'visa_type_id',
            'id',
            'id'
        );
    }
}
