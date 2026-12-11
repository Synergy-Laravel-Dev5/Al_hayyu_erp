<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HgoQuotaPayment extends Model
{
    use HasFactory;

    protected $table = 'hgo_quota_payments';

    protected $fillable = [
        'user_id',
        'hajj_season_id',
        'amount',
        'payment_date',
        'reference_no',
        'remarks',
        'image',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function hajjSeason()
    {
        return $this->belongsTo(HajjSeason::class, 'hajj_season_id');
    }

    public function agents()
{
    return $this->belongsTo(AccountUser::class, 'agent_id');
}
}
