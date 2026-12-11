<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class AccountUser extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'account_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'status',
        'account_no',
        'quota',
        'haji_per_quota',
        'price_per_haji',
        'mora_percentage',
        'user_Munazzam',
        'user_opap',
        'wallet_vendor',
        'vendor_payment',
        'user_role',
    ];

    public function isActive(): bool
    {
        return (int)$this->status === 1;
    }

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

    public function transactions(): HasMany
    {
        return $this->hasMany(AgentTransaction::class, 'user_id');
    }

    public function vendorWallets(): HasMany
    {
        return $this->hasMany(VendorWallet::class, 'agent_id', 'id')->where('pop', 0);
    }

    public function agent(): HasMany
    {
        return $this->hasMany(VendorWallet::class, 'agent_id', 'id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(AccountClient::class, 'agent_id');
    }

    public function company(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Company::class, 'account_user_id');
    }

    public function getCompanyAttribute()
    {
        return $this->relationLoaded('company') ? $this->getRelation('company') : \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($this);
    }
}
