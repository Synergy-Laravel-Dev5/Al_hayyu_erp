<?php

namespace App\Models;

use App\Enums\CurrencyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'companies';

    protected $guarded = [];

    protected $casts = [
        'currency_type' => CurrencyType::class,
        'established_on' => 'date',
        'dts_expiry' => 'date',
        'iata_expiry' => 'date',
        'director_cnic_expiry' => 'date',
        'permissions' => 'array',
    ];

    public function addresses()
    {
        return $this->hasMany(CompanyAddress::class);
    }

    public function directors()
    {
        return $this->hasMany(CompanyDirector::class);
    }

    public function banks()
    {
        return $this->hasMany(CompanyBank::class);
    }

    public function contactNumbers()
    {
        return $this->hasMany(CompanyContactNumber::class);
    }

    public function emails()
    {
        return $this->hasMany(CompanyEmail::class);
    }

    public function licenses()
    {
        return $this->hasMany(CompanyLicense::class);
    }

    public function login()
    {
        return $this->hasOne(CompanyLogin::class);
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'company_package')->withTimestamps();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function accountUser()
    {
        return $this->belongsTo(AccountUser::class, 'account_user_id');
    }

    public function getNameAttribute(): ?string
    {
        return $this->company_name;
    }

    public function getAllocatedQuotaAttribute($value): int
    {
        if ($value !== null && $value > 0) {
            return (int) $value;
        }
        $approvedPax = (int) $this->bookings()->whereIn('status', ['approved', 'confirmed'])->sum('no_of_pax');
        return (int) ($this->quota ?? 0) + $approvedPax;
    }

    public function getApprovedPaxCountAttribute(): int
    {
        return (int) $this->bookings()->whereIn('status', ['approved', 'confirmed'])->sum('no_of_pax');
    }

    public function getPendingPaxCountAttribute(): int
    {
        return (int) $this->bookings()->whereNotIn('status', ['approved', 'confirmed', 'rejected', 'cancelled'])->sum('no_of_pax');
    }

    public function getBookedPaxCountAttribute(): int
    {
        return (int) $this->bookings()->whereNotIn('status', ['rejected', 'cancelled'])->sum('no_of_pax');
    }

    public function getRemainingQuotaAttribute(): int
    {
        $allocated = $this->allocated_quota;
        $booked = $this->booked_pax_count;
        return max(0, $allocated - $booked);
    }
}
