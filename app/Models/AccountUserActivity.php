<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountUserActivity extends Model
{
    use HasFactory;

    protected $table = 'account_user_activities';

    protected $fillable = [
        'user_id',
        'activity_type',
        'details',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
