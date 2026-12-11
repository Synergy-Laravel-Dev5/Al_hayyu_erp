<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'quota',
        'status',
        'company_id',
        'can_approve_booking',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function packages()
    {
        return $this->hasMany(Package::class);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(['Admin', 'admin', 'Super Admin']) || $this->id === 1;
    }

    public function isHgo(): bool
    {
        return $this->hasRole(['HGO', 'hgo']) || ($this->user_type ?? null) === 'hgo';
    }

    public function canApproveOrManage(): bool
    {
        return $this->isAdmin() || (bool) $this->can_approve_booking;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
