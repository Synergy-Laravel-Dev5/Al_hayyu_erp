<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'company_login_id',
        'actor_name',
        'activity_type',
        'details',
        'entity_id',
        'entity_type',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function companyLogin()
    {
        return $this->belongsTo(CompanyLogin::class);
    }
}
