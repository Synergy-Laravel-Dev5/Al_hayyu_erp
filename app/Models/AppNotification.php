<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AppNotification extends Model
{
    protected $fillable = [
        'user_id',
        'company_id',
        'company_login_id',
        'for_admin',
        'title',
        'message',
        'type',
        'icon',
        'link',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'for_admin' => 'boolean',
        'is_read'   => 'boolean',
        'read_at'   => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope notifications for currently authenticated user/company
     */
    public function scopeForCurrentAuth($query)
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            return $query->where('company_id', $companyId);
        }

        // Web / Admin user
        $userId = Auth::guard('web')->id();
        return $query->where(function ($q) use ($userId) {
            $q->where('for_admin', true);
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        });
    }
}
