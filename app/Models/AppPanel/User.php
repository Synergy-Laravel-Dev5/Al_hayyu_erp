<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'al_afuw_users';

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'status',
        'role',
        'profile_picture',
        'phone',
        'passport',
        'cnic',
        'cnic_front',
        'cnic_back',
        'visa',
        'ticket',
        'otp_code',
        'user_type',
        'company_name',
        'hgo_id',
        'logo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        static::saving(function ($user) {
            if (!empty($user->cnic)) {
                $user->cnic = formatCnic($user->cnic);
            }
        });
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    private function getUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'storage/')) {
            return asset(str_replace('storage/', 'uploads/', $path));
        }
        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }
        if (str_starts_with($path, 'profile_pictures/') || str_starts_with($path, 'user_documents/')) {
            return asset('uploads/' . $path);
        }
        return asset($path);
    }

    public function getProfilePictureUrlAttribute(): ?string
    {
        return $this->getUrl($this->profile_picture);
    }

    public function getPassportUrlAttribute(): ?string
    {
        return $this->getUrl($this->passport);
    }

    public function getCnicUrlAttribute(): ?string
    {
        return $this->getUrl($this->cnic);
    }

    public function getCnicFrontUrlAttribute(): ?string
    {
        return $this->getUrl($this->cnic_front ?? $this->cnic);
    }

    public function getCnicBackUrlAttribute(): ?string
    {
        return $this->getUrl($this->cnic_back);
    }

    public function getVisaUrlAttribute(): ?string
    {
        return $this->getUrl($this->visa);
    }

    public function getTicketUrlAttribute(): ?string
    {
        return $this->getUrl($this->ticket);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) {
            return $this->logo;
        }
        return asset($this->logo);
    }

    public function activities()
    {
        return $this->hasMany(UserActivity::class, 'user_id');
    }

    public function hotelBookings()
    {
        return $this->hasMany(HotelBooking::class, 'user_id');
    }

    public function packageBookings()
    {
        return $this->hasMany(PackageBooking::class, 'user_id');
    }

    public function hajjPackages()
    {
        return $this->hasMany(HajjPackage::class, 'hgo_id');
    }

    public function umrahPackages()
    {
        return $this->hasMany(UmrahPackage::class, 'hgo_id');
    }

    public function domesticPackages()
    {
        return $this->hasMany(DomesticPackage::class, 'hgo_id');
    }

    public function internationalPackages()
    {
        return $this->hasMany(InternationalPackage::class, 'hgo_id');
    }

    public function hgo()
    {
        return $this->belongsTo(User::class, 'hgo_id');
    }

    public function clients()
    {
        return $this->hasMany(User::class, 'hgo_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isHgo(): bool
    {
        return in_array($this->user_type ?? '', ['hgo', 'company']) || ($this->role ?? '') === 'hgo';
    }
}
