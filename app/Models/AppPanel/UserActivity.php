<?php

namespace App\Models\AppPanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserActivity extends Model
{
    use HasFactory;

    protected $table = 'al_afuw_user_activities';

    protected $fillable = [
        'user_id',
        'activity_type',
        'details',
        'entity_id',
        'entity_type',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
